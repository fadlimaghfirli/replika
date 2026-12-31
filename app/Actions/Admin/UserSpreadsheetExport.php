<?php

namespace App\Actions\Admin;

use App\Enums\AcademicStatus;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use Illuminate\Database\Query\Builder;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use stdClass;

class UserSpreadsheetExport
{
    public function build(Builder $query, ?string $role): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()->setCreator('REPLIKA')->setTitle('Daftar Pengguna');
        $spreadsheet->getDefaultStyle()->getFont()->setName('Nunito')->setSize(11);

        $roles = $role === null
            ? [UserRole::Mahasiswa->value, UserRole::Dosen->value]
            : [$role];
        $sheets = [];
        $nextRows = [];

        foreach ($roles as $index => $key) {
            $sheet = $index === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $sheet->setTitle($key === UserRole::Mahasiswa->value ? 'Mahasiswa' : 'Dosen');
            $this->writeHeader($sheet, $key);
            $sheets[$key] = $sheet;
            $nextRows[$key] = 2;
        }

        // Gunakan query lengkap tanpa pagination; urutan setiap worksheet mengikuti tabel.
        foreach ($query->cursor() as $user) {
            $key = (string) $user->role;
            $row = $nextRows[$key]++;
            $this->writeUser($sheets[$key], $row, $user);
        }

        foreach ($sheets as $key => $sheet) {
            $lastRow = $nextRows[$key] - 1;
            $lastColumn = $key === UserRole::Mahasiswa->value ? 'I' : 'H';

            if ($lastRow > 1) {
                $sheet->setAutoFilter('A1:'.$lastColumn.$lastRow);
                $textColumns = $key === UserRole::Mahasiswa->value ? ['C', 'F'] : ['C', 'D', 'F'];

                foreach ($textColumns as $column) {
                    $sheet->getStyle($column.'2:'.$column.$lastRow)->getNumberFormat()
                        ->setFormatCode(NumberFormat::FORMAT_TEXT);
                }
            }
        }
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    private function writeHeader(Worksheet $sheet, string $role): void
    {
        $columns = $role === UserRole::Mahasiswa->value
            ? ['No.' => 8, 'Nama Lengkap' => 36, 'NIM' => 36, 'Angkatan' => 14, 'Email Institusi' => 46, 'No. WhatsApp' => 24, 'Status Akademik' => 23, 'Status Akun' => 24, 'Status Verifikasi Email' => 27]
            : ['No.' => 8, 'Nama Lengkap' => 36, 'NIDN' => 36, 'NIP' => 36, 'Email Institusi' => 46, 'No. WhatsApp' => 24, 'Status Akun' => 24, 'Status Verifikasi Email' => 27];

        $index = 1;
        foreach ($columns as $heading => $width) {
            $letter = Coordinate::stringFromColumnIndex($index++);
            $this->text($sheet, $letter.'1', $heading);
            $sheet->getColumnDimension($letter)->setWidth($width);
        }

        $range = 'A1:'.Coordinate::stringFromColumnIndex(count($columns)).'1';
        $style = $sheet->getStyle($range);
        $style->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF4D5E80');
        $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->freezePane('A2');
    }

    private function writeUser(Worksheet $sheet, int $row, stdClass $user): void
    {
        $status = AccountStatus::from((string) $user->account_status)->label();
        $verified = $user->email_verified_at === null ? 'Belum Terverifikasi' : 'Terverifikasi';

        $sheet->setCellValue('A'.$row, $row - 1);
        $this->text($sheet, 'B'.$row, (string) $user->name);
        $this->text($sheet, 'E'.$row, (string) $user->email);
        $this->text($sheet, 'F'.$row, (string) $user->whatsapp_number);

        if ($user->role === UserRole::Mahasiswa->value) {
            $this->text($sheet, 'C'.$row, (string) $user->nim);
            if ($user->cohort_year !== null) {
                $sheet->setCellValue('D'.$row, (int) $user->cohort_year);
            }
            $this->text($sheet, 'G'.$row, $user->academic_status === null ? '' : AcademicStatus::from((string) $user->academic_status)->label());
            $this->text($sheet, 'H'.$row, $status);
            $this->text($sheet, 'I'.$row, $verified);
        } else {
            $this->text($sheet, 'C'.$row, (string) $user->nidn);
            $this->text($sheet, 'D'.$row, (string) $user->nip);
            $this->text($sheet, 'G'.$row, $status);
            $this->text($sheet, 'H'.$row, $verified);
        }
    }

    private function text(Worksheet $sheet, string $cell, string $value): void
    {
        // Nilai masukan pengguna tidak boleh diinterpretasikan sebagai formula Excel.
        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
    }
}
