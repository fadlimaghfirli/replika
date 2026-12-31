<?php

use App\Actions\Admin\UserSpreadsheetTemplate;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

it('mengimpor seribu mahasiswa pada batas kapasitas template', function () {
    // RefreshDatabase dipasang global di tests/Pest.php. Pastikan juga
    // konfigurasi testing sudah terisolasi sebelum menjalankan test ini.
    expect(app()->environment('testing'))->toBeTrue();
    expect(DB::connection()->getDriverName())->toBe('sqlite');
    expect(DB::connection()->getDatabaseName())->toBe(':memory:');

    Storage::fake('local');
    Notification::fake();
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());

    $book = app(UserSpreadsheetTemplate::class)->build(UserRole::Mahasiswa);
    $sheet = $book->getSheet(1);
    for ($index = 1; $index <= 1000; $index++) {
        $row = $index + 1;
        $nim = str_pad((string) $index, 12, '0', STR_PAD_LEFT);
        $sheet->setCellValueExplicit('A'.$row, 'Mahasiswa Kapasitas '.$index, DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('B'.$row, $nim, DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('C'.$row, '2024', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('D'.$row, 'Aktif', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('E'.$row, '+6281234567890', DataType::TYPE_STRING);
    }

    $path = tempnam(sys_get_temp_dir(), 'replika-capacity-');
    $this->assertNotFalse($path);
    try {
        (new Xlsx($book))->save($path);
        $contents = file_get_contents($path);
        $this->assertNotFalse($contents);
        $file = UploadedFile::fake()->createWithContent('template.xlsx', $contents);
    } finally {
        $book->disconnectWorksheets();
        unlink($path);
    }

    $previewStart = hrtime(true);
    $preview = $this->postJson(route('admin.users.import.preview'), [
        'role' => 'mahasiswa',
        'file' => $file,
    ])->assertOk()->assertJsonPath('summary', [
        'total' => 1000,
        'valid' => 1000,
        'duplicate' => 0,
        'invalid' => 0,
    ]);
    $previewSeconds = (hrtime(true) - $previewStart) / 1_000_000_000;

    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('student_profiles', 0);

    $cookieName = (string) config('session.cookie');
    $cookie = $preview->getCookie($cookieName);
    $this->assertNotNull($cookie);
    $this->withCredentials()->withCookie($cookieName, $cookie->getValue());
    $id = $preview->json('preview_id');
    $url = route('admin.users.import.confirm', $id);

    $confirmStart = hrtime(true);
    $this->postJson($url, ['confirmed' => true])->assertOk()
        ->assertJsonPath('created', 1000)
        ->assertJsonPath('pending', 1000)
        ->assertJsonPath('inactive', 0)
        ->assertJsonPath('duplicate', 0)
        ->assertJsonPath('invalid', 0)
        ->assertJsonPath('total', 1000)
        ->assertJsonPath('report', null);
    $confirmSeconds = (hrtime(true) - $confirmStart) / 1_000_000_000;

    $this->assertDatabaseCount('users', 1001);
    $this->assertDatabaseCount('student_profiles', 1000);
    foreach (['000000000001', '000000001000'] as $nim) {
        $this->assertDatabaseHas('student_profiles', ['nim' => $nim]);
        $this->assertDatabaseHas('users', [
            'email' => $nim.'@student.trunojoyo.ac.id',
            'account_status' => 'menunggu_aktivasi',
            'email_verified_at' => null,
            'whatsapp_number' => '+6281234567890',
        ]);
    }

    $this->getJson(route('admin.users.import.show', $id))->assertNotFound();
    $this->postJson($url, ['confirmed' => true])->assertNotFound();
    $this->assertDatabaseCount('users', 1001);
    expect(Storage::disk('local')->files('user-import-previews'))->toBe([]);
    Notification::assertNothingSent();

    fwrite(STDOUT, sprintf(
        "\nKapasitas 1000 | hashing=%s | bcrypt rounds=%s | preview=%.2f s | konfirmasi=%.2f s | peak memory PHP=%.1f MiB\n",
        (string) config('hashing.driver', 'bcrypt'),
        (string) config('hashing.bcrypt.rounds', 'default'),
        $previewSeconds,
        $confirmSeconds,
        memory_get_peak_usage(true) / 1024 / 1024,
    ));
});
