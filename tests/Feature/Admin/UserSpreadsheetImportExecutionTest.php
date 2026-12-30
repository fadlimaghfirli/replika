<?php

use App\Actions\Admin\ManageAcademicUser;
use App\Actions\Admin\UserSpreadsheetTemplate;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** @param list<list<string|int|null>> $rows */
function executionWorkbook(UserRole $role, array $rows): UploadedFile
{
    $book = app(UserSpreadsheetTemplate::class)->build($role);
    $sheet = $book->getSheet(1);
    foreach ($rows as $index => $row) {
        foreach ($row as $column => $value) {
            if ($value !== null) {
                $sheet->setCellValueExplicit([$column + 1, $index + 2], $value, is_int($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
        }
    }
    $path = tempnam(sys_get_temp_dir(), 'replika-execution-');
    if ($path === false) {
        throw new RuntimeException('Tidak dapat membuat file uji.');
    }
    try {
        (new Xlsx($book))->save($path);
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Tidak dapat membaca file uji.');
        }

        return UploadedFile::fake()->createWithContent('template.xlsx', $contents);
    } finally {
        $book->disconnectWorksheets();
        unlink($path);
    }
}

beforeEach(function () {
    Storage::fake('local');
    Notification::fake();
});

it('membuat hanya akun valid, melaporkan baris dilewati dan mencegah impor ulang', function () {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $file = executionWorkbook(UserRole::Mahasiswa, [
        ['Aktif', '0001', 2024, 'Aktif', '+6281234567890'],
        ['Alumni', '0002', 2023, 'Alumni'],
        ['Nonaktif', '0003', 2024, 'Nonaktif'],
        ['=1+1', '0004', 2024, 'Aktif'],
        ['Duplikat B', '0004', 2024, 'Aktif'],
        ['Numerik', 123, 2024, 'Aktif'],
    ]);
    $preview = $this->postJson(route('admin.users.import.preview'), ['role' => 'mahasiswa', 'file' => $file])->assertOk()
        ->assertJsonPath('summary', ['total' => 6, 'valid' => 3, 'duplicate' => 2, 'invalid' => 1]);
    $cookieName = (string) config('session.cookie');
    $cookie = $preview->getCookie($cookieName);
    $this->assertNotNull($cookie);
    $this->withCredentials()->withCookie($cookieName, $cookie->getValue());
    $id = $preview->json('preview_id');
    $url = route('admin.users.import.confirm', $id);
    $this->postJson($url, ['confirmed' => false])->assertUnprocessable();
    $this->assertDatabaseCount('users', 1);
    $result = $this->postJson($url, ['confirmed' => true, 'rows' => [['role' => 'admin']]])->assertOk()
        ->assertJsonPath('created', 3)->assertJsonPath('pending', 2)->assertJsonPath('inactive', 1)
        ->assertJsonPath('duplicate', 2)->assertJsonPath('invalid', 1)->assertJsonPath('total', 6);
    $this->assertDatabaseCount('users', 4);
    $this->assertDatabaseCount('student_profiles', 3);
    $this->assertDatabaseHas('users', ['email' => '0001@student.trunojoyo.ac.id', 'account_status' => 'menunggu_aktivasi', 'email_verified_at' => null, 'whatsapp_number' => '+6281234567890']);
    $this->assertDatabaseHas('users', ['email' => '0002@student.trunojoyo.ac.id', 'account_status' => 'menunggu_aktivasi']);
    $this->assertDatabaseHas('users', ['email' => '0003@student.trunojoyo.ac.id', 'account_status' => 'nonaktif']);
    $this->assertDatabaseMissing('student_profiles', ['nim' => '0004']);
    $path = tempnam(sys_get_temp_dir(), 'replika-report-test-');
    $this->assertNotFalse($path);
    try {
        file_put_contents($path, base64_decode($result->json('report'), true));
        $book = IOFactory::load($path);
        $sheet = $book->getActiveSheet();
        expect($sheet->getHighestDataRow())->toBe(4)
            ->and($sheet->getCell('C2')->getValue())->toBe('=1+1')
            ->and($sheet->getCell('C2')->getDataType())->toBe(DataType::TYPE_STRING)
            ->and($sheet->getCell('D2')->getValue())->toBe('0004');
        $book->disconnectWorksheets();
    } finally {
        unlink($path);
    }
    $this->getJson(route('admin.users.import.show', $id))->assertNotFound();
    $this->postJson($url, ['confirmed' => true])->assertNotFound();
    $this->assertDatabaseCount('users', 4);
    expect(Storage::disk('local')->files('user-import-previews'))->toBe([]);
    Notification::assertNothingSent();
});

it('membuat dosen dengan identitas utuh dan tanpa laporan ketika semua valid', function () {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $preview = $this->postJson(route('admin.users.import.preview'), ['role' => 'dosen', 'file' => executionWorkbook(UserRole::Dosen, [['Dosen Uji', '00001', '000000000000000123', 'dosen.uji@trunojoyo.ac.id', '081234567890']])])->assertOk();
    $cookieName = (string) config('session.cookie');
    $cookie = $preview->getCookie($cookieName);
    $this->assertNotNull($cookie);
    $this->withCredentials()->withCookie($cookieName, $cookie->getValue());
    $this->postJson(route('admin.users.import.confirm', $preview->json('preview_id')), ['confirmed' => true])->assertOk()
        ->assertJsonPath('created', 1)->assertJsonPath('pending', 1)->assertJsonPath('report', null);
    $this->assertDatabaseHas('lecturer_profiles', ['nidn' => '00001', 'nip' => '000000000000000123']);
    $this->assertDatabaseHas('users', ['email' => 'dosen.uji@trunojoyo.ac.id', 'account_status' => 'menunggu_aktivasi', 'whatsapp_number' => '081234567890', 'email_verified_at' => null]);
    Notification::assertNothingSent();
});

it('membatalkan seluruh impor apabila identitas menjadi duplikat setelah preview', function () {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $preview = $this->postJson(route('admin.users.import.preview'), ['role' => 'mahasiswa', 'file' => executionWorkbook(UserRole::Mahasiswa, [['A', '0001', 2024, 'Aktif'], ['B', '0002', 2024, 'Aktif']])])->assertOk()->assertJsonPath('summary.valid', 2);
    $cookieName = (string) config('session.cookie');
    $cookie = $preview->getCookie($cookieName);
    $this->assertNotNull($cookie);
    $this->withCredentials()->withCookie($cookieName, $cookie->getValue());
    app(ManageAcademicUser::class)->save(['role' => 'dosen', 'name' => 'Akun lama', 'nidn' => '0002', 'email' => 'lama@trunojoyo.ac.id']);
    $id = $preview->json('preview_id');
    $this->postJson(route('admin.users.import.confirm', $id), ['confirmed' => true])->assertStatus(409);
    $this->assertDatabaseCount('users', 2);
    $this->assertDatabaseCount('student_profiles', 0);
    $this->assertDatabaseHas('users', ['name' => 'Akun lama', 'email' => 'lama@trunojoyo.ac.id']);
    $this->getJson(route('admin.users.import.show', $id))->assertOk();
    Notification::assertNothingSent();
});

it('menolak sesi berbeda, request bersamaan dan preview kedaluwarsa', function () {
    $id = (string) Str::uuid();
    $this->postJson(route('admin.users.import.confirm', $id), ['confirmed' => true])->assertUnauthorized();
    $this->actingAs(User::factory()->withRole(UserRole::Mahasiswa)->create())->postJson(route('admin.users.import.confirm', $id), ['confirmed' => true])->assertForbidden();
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $preview = $this->postJson(route('admin.users.import.preview'), ['role' => 'mahasiswa', 'file' => executionWorkbook(UserRole::Mahasiswa, [['A', '0001', 2024, 'Aktif']])])->assertOk();
    $cookieName = (string) config('session.cookie');
    $cookie = $preview->getCookie($cookieName);
    $this->assertNotNull($cookie);
    $id = $preview->json('preview_id');
    $url = route('admin.users.import.confirm', $id);
    $this->withCredentials()->withCookie($cookieName, Str::random(40));
    $this->postJson($url, ['confirmed' => true])->assertNotFound();
    $this->withCookie($cookieName, $cookie->getValue());
    $lock = Cache::lock('user-import:'.$id, 900);
    expect($lock->get())->toBeTrue();
    try {
        $this->postJson($url, ['confirmed' => true])->assertStatus(409);
        $this->deleteJson(route('admin.users.import.discard', $id))->assertStatus(409);
    } finally {
        $lock->release();
    }
    $this->travel(31)->minutes();
    $this->postJson($url, ['confirmed' => true])->assertStatus(410);
    $this->assertDatabaseCount('student_profiles', 0);
    Notification::assertNothingSent();
});

it('menolak konfirmasi ketika tidak ada baris valid', function () {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $preview = $this->postJson(route('admin.users.import.preview'), ['role' => 'mahasiswa', 'file' => executionWorkbook(UserRole::Mahasiswa, [['A', 123, 2024, 'Aktif']])])->assertOk()->assertJsonPath('summary.valid', 0);
    $cookieName = (string) config('session.cookie');
    $cookie = $preview->getCookie($cookieName);
    $this->assertNotNull($cookie);
    $this->withCredentials()->withCookie($cookieName, $cookie->getValue());
    $this->postJson(route('admin.users.import.confirm', $preview->json('preview_id')), ['confirmed' => true])->assertUnprocessable();
    $this->assertDatabaseCount('users', 1);
    Notification::assertNothingSent();
});

it('melakukan rollback jika penyimpanan akun kedua gagal setelah akun pertama dibuat', function () {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $preview = $this->postJson(route('admin.users.import.preview'), ['role' => 'mahasiswa', 'file' => executionWorkbook(UserRole::Mahasiswa, [['Pertama', '0001', 2024, 'Aktif'], ['Kedua', '0002', 2024, 'Aktif']])])->assertOk()->assertJsonPath('summary.valid', 2);
    $cookieName = (string) config('session.cookie');
    $cookie = $preview->getCookie($cookieName);
    $this->assertNotNull($cookie);
    $this->withCredentials()->withCookie($cookieName, $cookie->getValue());
    User::creating(function (User $user): void {
        if ($user->email === '0002@student.trunojoyo.ac.id') {
            throw ValidationException::withMessages(['email' => 'Simulasi konflik penyimpanan.']);
        }
    });
    $this->postJson(route('admin.users.import.confirm', $preview->json('preview_id')), ['confirmed' => true])->assertStatus(409);
    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('student_profiles', 0);
    Notification::assertNothingSent();
});
