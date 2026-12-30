<?php

use App\Enums\AcademicStatus;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

function readUserExportWorkbook(TestResponse $response): Spreadsheet
{
    $path = tempnam(sys_get_temp_dir(), 'replika-export-');
    if ($path === false) {
        throw new RuntimeException('Tidak dapat membuat file sementara pengujian.');
    }

    try {
        file_put_contents($path, $response->streamedContent());

        return (new Xlsx)->load($path);
    } finally {
        unlink($path);
    }
}

beforeEach(function () {
    $this->withoutVite();
});

it('membatasi ekspor kepada admin terverifikasi dan memvalidasi filter', function () {
    $url = route('admin.users.export');
    $this->get($url)->assertRedirect(route('login'));
    $admin = User::factory()->withRole(UserRole::Admin)->unverified()->create();
    $this->actingAs($admin)->get($url)->assertRedirect(route('verification.notice'));

    foreach ([UserRole::Mahasiswa, UserRole::Dosen] as $role) {
        $this->actingAs(User::factory()->withRole($role)->create())->get($url)->assertForbidden();
    }

    $admin->forceFill(['email_verified_at' => now()])->save();
    $this->actingAs($admin)->getJson(route('admin.users.export', ['role' => 'admin']))
        ->assertUnprocessable()->assertJsonValidationErrors('role');
    $this->getJson(route('admin.users.export', ['status' => 'asing']))
        ->assertUnprocessable()->assertJsonValidationErrors('status');
});

it('mengekspor kedua peran tanpa rahasia akun dan menjaga data sebagai teks', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $student = User::factory()->withRole(UserRole::Mahasiswa)->create([
        'name' => '=1+1', 'whatsapp_number' => '+6281234567890',
        'recovery_email' => 'rahasia@example.test',
    ]);
    $student->studentProfile()->create([
        'nim' => '0012345678', 'cohort_year' => 2024, 'academic_status' => AcademicStatus::Alumni,
    ]);
    $lecturer = User::factory()->withRole(UserRole::Dosen)->unverified()->create([
        'name' => 'Dosen Uji', 'account_status' => AccountStatus::PendingActivation,
    ]);
    $lecturer->lecturerProfile()->create(['nidn' => '0098765432', 'nip' => '000000000000000123']);

    $response = $this->actingAs($admin)->get(route('admin.users.export'));
    $response->assertOk()->assertDownload('pengguna-semua.xlsx')
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->assertHeader('Cache-Control', 'no-store, private');
    $book = readUserExportWorkbook($response);

    try {
        expect($book->getSheetNames())->toBe(['Mahasiswa', 'Dosen']);
        $students = $book->getSheet(0);
        $lecturers = $book->getSheet(1);
        expect($students->rangeToArray('A1:I1', null, false, false)[0])->toBe([
            'No.', 'Nama Lengkap', 'NIM', 'Angkatan', 'Email Institusi', 'No. WhatsApp', 'Status Akademik', 'Status Akun', 'Status Verifikasi Email',
        ])->and($lecturers->rangeToArray('A1:H1', null, false, false)[0])->toBe([
            'No.', 'Nama Lengkap', 'NIDN', 'NIP', 'Email Institusi', 'No. WhatsApp', 'Status Akun', 'Status Verifikasi Email',
        ])->and($students->getHighestDataRow())->toBe(2)
            ->and($lecturers->getHighestDataRow())->toBe(2)
            ->and($students->getCell('B2')->getValue())->toBe('=1+1')
            ->and($students->getCell('B2')->getDataType())->toBe(DataType::TYPE_STRING)
            ->and($students->getCell('C2')->getValue())->toBe('0012345678')
            ->and($students->getCell('F2')->getValue())->toBe('+6281234567890')
            ->and($students->getCell('G2')->getValue())->toBe('Alumni')
            ->and($students->getCell('H2')->getValue())->toBe('Aktif')
            ->and($students->getCell('I2')->getValue())->toBe('Terverifikasi')
            ->and($lecturers->getCell('C2')->getValue())->toBe('0098765432')
            ->and($lecturers->getCell('D2')->getValue())->toBe('000000000000000123')
            ->and($lecturers->getCell('G2')->getValue())->toBe('Menunggu Aktivasi')
            ->and($lecturers->getCell('H2')->getValue())->toBe('Belum Terverifikasi');

        foreach ([[$students, ['C', 'F']], [$lecturers, ['C', 'D']]] as [$sheet, $columns]) {
            expect($sheet->getFreezePane())->toBe('A2');
            foreach ($columns as $column) {
                expect($sheet->getCell($column.'2')->getDataType())->toBe(DataType::TYPE_STRING)
                    ->and($sheet->getStyle($column.'2')->getNumberFormat()->getFormatCode())->toBe(NumberFormat::FORMAT_TEXT);
            }
        }
    } finally {
        $book->disconnectWorksheets();
    }

    $this->assertDatabaseCount('users', 3);
    $this->assertDatabaseCount('account_email_links', 0);
});

it('mengekspor seluruh hasil filter tabel lintas halaman dengan urutan sama', function () {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());

    for ($i = 1; $i <= 12; $i++) {
        $user = User::factory()->withRole(UserRole::Mahasiswa)->create(['name' => sprintf('Uji %% %02d', $i)]);
        $user->studentProfile()->create(['nim' => sprintf('0001%02d', $i), 'cohort_year' => 2024]);
    }
    foreach ([
        ['Uji X', 2024, AcademicStatus::Active, AccountStatus::Active],
        ['Uji % Angkatan lain', 2023, AcademicStatus::Active, AccountStatus::Active],
        ['Uji % Alumni', 2024, AcademicStatus::Alumni, AccountStatus::Active],
        ['Uji % Nonaktif', 2024, AcademicStatus::Active, AccountStatus::Inactive],
    ] as $index => [$name, $year, $academic, $status]) {
        $user = User::factory()->withRole(UserRole::Mahasiswa)->create(['name' => $name, 'account_status' => $status]);
        $user->studentProfile()->create(['nim' => '0002'.$index, 'cohort_year' => $year, 'academic_status' => $academic]);
    }
    $lecturer = User::factory()->withRole(UserRole::Dosen)->create(['name' => 'Uji % Dosen']);
    $lecturer->lecturerProfile()->create(['nidn' => '000300']);

    $filters = ['q' => 'Uji %', 'role' => 'mahasiswa', 'status' => 'aktif', 'academic_status' => 'aktif', 'cohort_year' => 2024];
    $first = $this->getJson(route('admin.users.index', $filters))->assertOk()->assertJsonPath('users.total', 12)->assertJsonCount(10, 'users.data')->json('users.data');
    $second = $this->getJson(route('admin.users.index', [...$filters, 'page' => 2]))->assertOk()->assertJsonCount(2, 'users.data')->json('users.data');
    $expected = array_column([...$first, ...$second], 'nim');

    $response = $this->get(route('admin.users.export', [...$filters, 'page' => 2]));
    $response->assertOk()->assertDownload('pengguna-mahasiswa.xlsx');
    $book = readUserExportWorkbook($response);

    try {
        $sheet = $book->getSheet(0);
        expect($book->getSheetNames())->toBe(['Mahasiswa'])
            ->and($sheet->getHighestDataRow())->toBe(13)
            ->and(array_column($sheet->rangeToArray('C2:C13', null, false, false), 0))->toBe($expected);
    } finally {
        $book->disconnectWorksheets();
    }
});

it('mengekspor worksheet dosen saja dan mempertahankan header jika hasil kosong', function () {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $user = User::factory()->withRole(UserRole::Dosen)->create();
    $user->lecturerProfile()->create(['nidn' => '000123']);
    $response = $this->get(route('admin.users.export', ['role' => 'dosen', 'q' => '000123']));
    $response->assertOk()->assertDownload('pengguna-dosen.xlsx');
    $book = readUserExportWorkbook($response);

    try {
        expect($book->getSheetNames())->toBe(['Dosen'])
            ->and($book->getSheet(0)->getCell('C2')->getValue())->toBe('000123');
    } finally {
        $book->disconnectWorksheets();
    }

    $response = $this->get(route('admin.users.export', ['q' => 'TIDAK-ADA-DATA-XYZ']));
    $response->assertOk()->assertDownload('pengguna-semua.xlsx');
    $book = readUserExportWorkbook($response);

    try {
        expect($book->getSheetNames())->toBe(['Mahasiswa', 'Dosen'])
            ->and($book->getSheet(0)->getHighestDataRow())->toBe(1)
            ->and($book->getSheet(1)->getHighestDataRow())->toBe(1);
    } finally {
        $book->disconnectWorksheets();
    }
});
