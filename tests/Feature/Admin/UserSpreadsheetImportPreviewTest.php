<?php

use App\Actions\Admin\ManageAcademicUser;
use App\Actions\Admin\UserSpreadsheetTemplate;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** @param array<int, array<int, string|int|null>> $rows */
function importPreviewFile(UserRole $role, array $rows, ?Closure $modify = null): UploadedFile
{
    $book = app(UserSpreadsheetTemplate::class)->build($role);
    $sheet = $book->getSheet(1);
    foreach ($rows as $row => $values) {
        foreach ($values as $index => $value) {
            if ($value !== null) {
                $sheet->setCellValueExplicit([$index + 1, $row], $value, is_int($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
        }
    }
    if ($modify !== null) {
        $modify($sheet);
    }
    $path = tempnam(sys_get_temp_dir(), 'replika-import-');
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

it('memvalidasi mahasiswa tanpa menyimpan akun dan menandai seluruh duplikat', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $this->actingAs($admin);
    app(ManageAcademicUser::class)->save(['role' => 'dosen', 'name' => 'Dosen Lama', 'nidn' => '0099', 'email' => 'lama@trunojoyo.ac.id']);
    $file = importPreviewFile(UserRole::Mahasiswa, [
        2 => ['Valid', '0001', 2024, 'Aktif', '+6281234567890'],
        3 => ['Duplikat lintas peran', '0099', 2024, 'Aktif'],
        4 => ['Duplikat A', '0002', 2024, 'Aktif'],
        5 => ['Duplikat B', '0002', 2024, 'Alumni'],
        6 => ['NIM numerik', 123, 2024, 'Aktif'],
        8 => ['Nonaktif', '0003', 2024, 'Nonaktif'],
    ]);
    $response = $this->postJson(route('admin.users.import.preview'), ['role' => 'mahasiswa', 'file' => $file]);
    $response->assertOk()->assertJsonPath('summary', ['total' => 6, 'valid' => 2, 'duplicate' => 3, 'invalid' => 1])
        ->assertJsonPath('rows.0.data.nim', '0001')->assertJsonPath('rows.0.data.email', '0001@student.trunojoyo.ac.id')
        ->assertJsonPath('rows.4.status', 'invalid')->assertJsonPath('rows.5.row', 8)
        ->assertJsonMissingPath('rows.4.errors.email')
        ->assertJsonCount(1, 'rows.4.errors.nim');
    $id = $response->json('preview_id');
    $cookieName = (string) config('session.cookie');
    $sessionCookie = $response->getCookie($cookieName);
    $this->assertNotNull($sessionCookie);
    $sessionId = $sessionCookie->getValue();

    // Akun yang sama pada sesi lain tetap tidak boleh membaca pratinjau.
    $this->withCredentials()->withCookie($cookieName, Str::random(40));
    $this->getJson(route('admin.users.import.show', $id))->assertNotFound();

    // Simulasikan browser yang mengirim kembali cookie sesi asli.
    $this->withCookie($cookieName, $sessionId);
    $this->getJson(route('admin.users.import.show', $id))->assertOk()->assertJsonPath('preview_id', $id);
    $this->assertDatabaseCount('users', 2);
    $this->assertDatabaseCount('student_profiles', 0);
    Notification::assertNothingSent();
    expect(Storage::disk('local')->files('user-import-previews'))->toHaveCount(1);
    $this->deleteJson(route('admin.users.import.discard', $id))->assertNoContent();
    $this->getJson(route('admin.users.import.show', $id))->assertNotFound();
});

it('memvalidasi dosen dan menolak formula tanpa menghitung nilainya', function () {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $file = importPreviewFile(UserRole::Dosen, [
        2 => ['Dosen Baru', '0001', '000000000000000123', 'BARU@trunojoyo.ac.id', '+6281234567890'],
        3 => ['Dosen Salah', '0002', null, 'salah@example.com'],
        4 => ['Formula', '0003', null, 'formula@trunojoyo.ac.id'],
    ], fn ($sheet) => $sheet->setCellValue('A4', '=1+1'));
    $this->postJson(route('admin.users.import.preview'), ['role' => 'dosen', 'file' => $file])
        ->assertOk()->assertJsonPath('summary.valid', 1)->assertJsonPath('summary.invalid', 2)
        ->assertJsonPath('rows.0.data.nip', '000000000000000123')->assertJsonPath('rows.0.data.email', 'baru@trunojoyo.ac.id')
        ->assertJsonPath('rows.0.data.nidn', '0001')->assertJsonPath('rows.0.data.whatsapp_number', '+6281234567890');
    $this->assertDatabaseCount('users', 1);
});

it('menolak file palsu, template salah, kosong, header salah dan baris di luar batas', function () {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    foreach ([
        UploadedFile::fake()->createWithContent('palsu.xlsx', 'bukan xlsx'),
        importPreviewFile(UserRole::Dosen, []),
        importPreviewFile(UserRole::Mahasiswa, []),
        importPreviewFile(UserRole::Mahasiswa, [], fn ($sheet) => $sheet->setCellValue('A1', 'Header salah')),
        importPreviewFile(UserRole::Mahasiswa, [1002 => ['Melebihi batas']]),
        importPreviewFile(UserRole::Mahasiswa, [], fn ($sheet) => $sheet->setCellValue('F2', 'Kolom ekstra')),
        UploadedFile::fake()->create('besar.xlsx', 5121),
    ] as $file) {
        $this->postJson(route('admin.users.import.preview'), ['role' => 'mahasiswa', 'file' => $file])->assertUnprocessable()->assertJsonValidationErrors('file');
    }
    expect(Storage::disk('local')->files('user-import-previews'))->toBe([]);
});

it('mempertahankan nol dan tanda tambah sebagai teks serta menolak angka berformat custom', function () {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $file = importPreviewFile(UserRole::Mahasiswa, [
        2 => ['Nomor internasional', '00026001', 2024, 'Aktif', '+6281234567890'],
        3 => ['Nomor lokal', '00026002', 2024, 'Aktif', '081234567891'],
        4 => ['Nomor tanpa plus', '00026003', 2024, 'Aktif', '6281234567892'],
        5 => ['Nomor numerik', 26004, 2024, 'Aktif', 6281234567893],
    ], function ($sheet) {
        $sheet->getStyle('B5')->getNumberFormat()->setFormatCode('"000"#');
        $sheet->getStyle('E5')->getNumberFormat()->setFormatCode('"+"0');
    });
    $this->postJson(route('admin.users.import.preview'), ['role' => 'mahasiswa', 'file' => $file])
        ->assertOk()->assertJsonPath('summary', ['total' => 4, 'valid' => 3, 'duplicate' => 0, 'invalid' => 1])
        ->assertJsonPath('rows.0.data.nim', '00026001')
        ->assertJsonPath('rows.0.data.whatsapp_number', '+6281234567890')
        ->assertJsonPath('rows.1.data.whatsapp_number', '081234567891')
        ->assertJsonPath('rows.2.data.whatsapp_number', '6281234567892')
        ->assertJsonPath('rows.3.data.nim', null)
        ->assertJsonPath('rows.3.data.whatsapp_number', null)
        ->assertJsonCount(1, 'rows.3.errors.nim')
        ->assertJsonCount(1, 'rows.3.errors.whatsapp_number')
        ->assertJsonMissingPath('rows.3.errors.email');
    $this->assertDatabaseCount('users', 1);
});

it('menolak conditional formatting yang bukan penanda nomor resmi', function () {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $file = importPreviewFile(UserRole::Mahasiswa, [2 => ['Valid', '0001', 2024, 'Aktif']], function ($sheet) {
        $rule = new Conditional;
        $rule->setConditionType(Conditional::CONDITION_EXPRESSION)->addCondition('1=1');
        $sheet->setConditionalStyles('B2:B1001', [$rule]);
    });
    $this->postJson(route('admin.users.import.preview'), ['role' => 'mahasiswa', 'file' => $file])
        ->assertUnprocessable()->assertJsonValidationErrors('file');
});

it('membatasi akses dan kedaluwarsa pratinjau', function () {
    $url = route('admin.users.import.preview');
    $this->postJson($url)->assertUnauthorized();
    $this->actingAs(User::factory()->withRole(UserRole::Mahasiswa)->create())->postJson($url)->assertForbidden();
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $this->actingAs($admin);
    $response = $this->postJson($url, ['role' => 'mahasiswa', 'file' => importPreviewFile(UserRole::Mahasiswa, [2 => ['Valid', '0001', 2024, 'Aktif']])])->assertOk();
    $id = $response->json('preview_id');
    $cookieName = (string) config('session.cookie');
    $sessionCookie = $response->getCookie($cookieName);
    $this->assertNotNull($sessionCookie);
    $this->withCredentials()->withCookie($cookieName, $sessionCookie->getValue());

    $this->travel(31)->minutes();
    $this->getJson(route('admin.users.import.show', $id))->assertStatus(410);
    expect(Storage::disk('local')->files('user-import-previews'))->toBe([]);
});
