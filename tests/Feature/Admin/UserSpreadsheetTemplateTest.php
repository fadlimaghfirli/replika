<?php

use App\Enums\UserRole;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Style\Protection;

it('membatasi unduhan template kepada admin terverifikasi', function () {
    $url = route('admin.users.template', ['role' => 'mahasiswa']);
    $this->get($url)->assertRedirect(route('login'));

    $admin = User::factory()->withRole(UserRole::Admin)->unverified()->create();
    $this->actingAs($admin)->get($url)->assertRedirect(route('verification.notice'));

    foreach ([UserRole::Mahasiswa, UserRole::Dosen] as $role) {
        $this->actingAs(User::factory()->withRole($role)->create())->get($url)->assertForbidden();
    }

    $admin->forceFill(['email_verified_at' => now()])->save();
    $this->actingAs($admin)->get('/admin/pengguna/template/admin')->assertNotFound();
    $this->get('/admin/pengguna/template/asing')->assertNotFound();
});

it('mengunduh template xlsx kosong dengan petunjuk dan format sesuai peran', function (string $role, string $sheetName, array $headers, array $textColumns) {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());

    $response = $this->get(route('admin.users.template', ['role' => $role]));
    $response->assertOk()->assertDownload('template-impor-'.$role.'.xlsx')
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $path = tempnam(sys_get_temp_dir(), 'replika-xlsx-');
    if ($path === false) {
        throw new RuntimeException('Tidak dapat membuat file sementara pengujian.');
    }

    try {
        file_put_contents($path, $response->streamedContent());
        $workbook = (new Xlsx)->load($path);

        try {
            expect($workbook->getSheetNames())->toBe(['Petunjuk', $sheetName])
                ->and($workbook->getActiveSheet()->getTitle())->toBe('Petunjuk');
            $instructions = $workbook->getSheet(0);
            $data = $workbook->getSheet(1);
            expect($instructions->getCell('D12')->getValue())->toBe('0012345678')
                ->and($data->rangeToArray('A1:E1', null, false, false)[0])->toBe($headers)
                ->and($data->rangeToArray('A2:E1001', null, false, false))->toBe(array_fill(0, 1000, array_fill(0, 5, null)))
                ->and($data->getFreezePane())->toBe('A2')
                ->and($data->getProtection()->getSheet())->toBeTrue()
                ->and($data->getProtection()->getFormatCells())->toBeTrue()
                ->and($data->getStyle('A1')->getProtection()->getLocked())->toBe(Protection::PROTECTION_PROTECTED)
                ->and($data->getStyle('A2')->getProtection()->getLocked())->toBe(Protection::PROTECTION_UNPROTECTED)
                ->and($data->getStyle('E1001')->getProtection()->getLocked())->toBe(Protection::PROTECTION_UNPROTECTED);

            foreach ($textColumns as $column) {
                foreach ([2, 1001] as $row) {
                    expect($data->getStyle($column.$row)->getNumberFormat()->getFormatCode())->toBe(NumberFormat::FORMAT_TEXT);
                    $validation = $data->getDataValidation($column.$row);
                    expect($validation->getType())->toBe(DataValidation::TYPE_CUSTOM)
                        ->and($validation->getShowErrorMessage())->toBeTrue();
                }
                $conditionals = array_values($data->getConditionalStyles($column.'2:'.$column.'1001'));
                expect($conditionals)->toHaveCount(1)
                    ->and($conditionals[0]->getConditionType())->toBe(Conditional::CONDITION_EXPRESSION)
                    ->and($conditionals[0]->getConditions())->toBe(['AND(NOT(ISBLANK('.$column.'2)),NOT(ISTEXT('.$column.'2)))']);
            }

            if ($role === 'mahasiswa') {
                foreach (['D2', 'D1001'] as $cell) {
                    $validation = $data->getDataValidation($cell);
                    expect($validation->getType())->toBe(DataValidation::TYPE_LIST)
                        ->and($validation->getFormula1())->toBe('"Aktif,Alumni,Nonaktif"');
                }
            } else {
                expect($data->getDataValidation('D2')->getType())->toBe(DataValidation::TYPE_NONE);
            }
        } finally {
            $workbook->disconnectWorksheets();
        }
    } finally {
        unlink($path);
    }

    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('student_profiles', 0);
    $this->assertDatabaseCount('lecturer_profiles', 0);
})->with([
    'mahasiswa' => ['mahasiswa', 'Data Mahasiswa', ['Nama Lengkap', 'NIM', 'Angkatan', 'Status Akademik', 'No. WhatsApp'], ['B', 'E']],
    'dosen' => ['dosen', 'Data Dosen', ['Nama Lengkap', 'NIDN', 'NIP', 'Email Institusi', 'No. WhatsApp'], ['B', 'C', 'E']],
]);
