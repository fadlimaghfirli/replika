<?php

namespace App\Actions\Admin;

use App\Enums\AcademicStatus;
use App\Enums\UserRole;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Style\Protection;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class UserSpreadsheetTemplate
{
    public const MAX_ROWS = 1000;

    /** Formula penanda visual yang juga diizinkan parser impor. */
    public static function textWarningFormula(string $cell): string
    {
        return 'AND(NOT(ISBLANK('.$cell.')),NOT(ISTEXT('.$cell.')))';
    }

    public function build(UserRole $role): Spreadsheet
    {
        $columns = $this->columns($role);
        $label = $role === UserRole::Mahasiswa ? 'Mahasiswa' : 'Dosen';
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()->setCreator('REPLIKA')->setTitle('Template Impor '.$label);
        $spreadsheet->getDefaultStyle()->getFont()->setName('Nunito')->setSize(11);

        $instructions = $spreadsheet->getActiveSheet();
        $instructions->setTitle('Petunjuk');
        $this->writeInstructions($instructions, $label, $columns);

        $data = $spreadsheet->createSheet();
        $data->setTitle('Data '.$label);
        $this->writeDataSheet($data, $role, $columns);
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /** @return list<array{header: string, requirement: string, instruction: string, example: string, width: int}> */
    private function columns(UserRole $role): array
    {
        $name = ['header' => 'Nama Lengkap', 'requirement' => 'Wajib', 'instruction' => 'Nama lengkap, maksimal 255 karakter.', 'example' => 'Pengguna Contoh', 'width' => 36];
        $whatsapp = ['header' => 'No. WhatsApp', 'requirement' => 'Opsional', 'instruction' => '8–15 digit, boleh diawali tanda +. Simpan sebagai teks.', 'example' => '+6281234567890', 'width' => 24];

        return match ($role) {
            UserRole::Mahasiswa => [
                $name,
                ['header' => 'NIM', 'requirement' => 'Wajib', 'instruction' => '1–32 digit dalam format teks. Email kampus dibentuk otomatis dari NIM.', 'example' => '0012345678', 'width' => 36],
                ['header' => 'Angkatan', 'requirement' => 'Wajib', 'instruction' => 'Tahun empat digit (1000 sampai '.now()->year.').', 'example' => '2024', 'width' => 16],
                ['header' => 'Status Akademik', 'requirement' => 'Wajib', 'instruction' => 'Pilih Aktif, Alumni, atau Nonaktif dari dropdown.', 'example' => AcademicStatus::Active->label(), 'width' => 24],
                $whatsapp,
            ],
            UserRole::Dosen => [
                $name,
                ['header' => 'NIDN', 'requirement' => 'Wajib', 'instruction' => '1–32 digit dalam format teks.', 'example' => '0012345678', 'width' => 36],
                ['header' => 'NIP', 'requirement' => 'Opsional', 'instruction' => '1–32 digit dalam format teks, atau kosongkan.', 'example' => '000000000000000123', 'width' => 36],
                ['header' => 'Email Institusi', 'requirement' => 'Wajib', 'instruction' => 'Alamat email dengan domain @trunojoyo.ac.id, maksimal 255 karakter.', 'example' => 'dosen.contoh@trunojoyo.ac.id', 'width' => 42],
                $whatsapp,
            ],
            default => throw new InvalidArgumentException('Template hanya tersedia untuk mahasiswa dan dosen.'),
        };
    }

    /** @param list<array{header: string, requirement: string, instruction: string, example: string, width: int}> $columns */
    private function writeInstructions(Worksheet $sheet, string $label, array $columns): void
    {
        $sheet->mergeCells('A1:D1');
        $this->text($sheet, 'A1', 'REPLIKA — Template Impor '.$label);
        $this->header($sheet, 'A1:D1');
        $sheet->getStyle('A1')->getFont()->setSize(16);
        $sheet->getRowDimension(1)->setRowHeight(32);

        $notes = [
            '1. Isi hanya worksheet Data '.$label.', mulai dari baris 2. Contoh pada Petunjuk bukan data impor.',
            '2. Jangan mengubah nama worksheet, judul kolom, atau urutan kolom. Jangan tambahkan kolom lain.',
            '3. Maksimal '.self::MAX_ROWS.' baris data per file dan 5 MB. Simpan sebagai .xlsx; baris kosong diabaikan.',
            '4. Identitas dan WhatsApp sudah berformat Text. Jangan ubah format; lihat panduan salin-tempel di bawah.',
            '5. Data diperiksa sebelum akun dibuat. Duplikat tidak menimpa akun yang sudah ada.',
            '6. Undangan aktivasi tidak dikirim otomatis. Status akun mengikuti aturan akademik REPLIKA.',
        ];

        foreach ($notes as $index => $note) {
            $row = $index + 3;
            $sheet->mergeCells('A'.$row.':D'.$row);
            $this->text($sheet, 'A'.$row, $note);
            $sheet->getRowDimension($row)->setRowHeight(30);
        }
        $sheet->getStyle('A3:D8')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);

        foreach (['A' => 'Kolom', 'B' => 'Ketentuan', 'C' => 'Cara Pengisian', 'D' => 'Contoh (fiktif)'] as $letter => $heading) {
            $this->text($sheet, $letter.'10', $heading);
        }
        $this->header($sheet, 'A10:D10');
        $sheet->getRowDimension(10)->setRowHeight(26);

        foreach ($columns as $index => $column) {
            $row = $index + 11;
            $this->text($sheet, 'A'.$row, $column['header']);
            $this->text($sheet, 'B'.$row, $column['requirement']);
            $this->text($sheet, 'C'.$row, $column['instruction']);
            $this->text($sheet, 'D'.$row, $column['example']);
            $sheet->getRowDimension($row)->setRowHeight(40);
        }
        $sheet->getStyle('A11:D15')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('D11:D15')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('A11:A15')->getFont()->setBold(true);
        foreach (['A' => 24, 'B' => 16, 'C' => 56, 'D' => 36] as $letter => $width) {
            $sheet->getColumnDimension($letter)->setWidth($width);
        }
        $sheet->mergeCells('A17:D17');
        $this->text($sheet, 'A17', 'Panduan salin-tempel data massal');
        $this->header($sheet, 'A17:D17');
        $sheet->getRowDimension(17)->setRowHeight(26);
        $pasteNotes = [
            '1. Ketik langsung pada kolom identitas atau WhatsApp: nol di depan dan tanda + dipertahankan oleh format Text bawaan.',
            '2. Dari Excel lain, pastikan nomor sumber benar-benar berupa teks, lalu salin seluruh rentang dan gunakan Paste Special > Values (Ctrl+Alt+V). Jangan menempel format sumber.',
            '3. Sel merah berarti nilai nonkosong bukan teks. Periksa nilai asli. Format Custom seperti "000"# hanya mengubah tampilan; tidak mengembalikan nomor asli.',
            "4. Jika data sumber sudah berubah, ambil ulang dari sumber asli. Jika perlu, ketik apostrof sebelum nomor (misalnya '000123 atau '+6281234567890). Jangan gunakan formula di worksheet Data.",
            '5. NIM/NIDN/NIP harus digit; WhatsApp boleh 08..., 62..., atau +62.... Pastikan nomor panjang tidak terpotong. Kolom opsional boleh dikosongkan.',
            '6. Header dan format dilindungi agar tidak mudah berubah. Sel data tetap bisa diisi. Peringatan Excel tidak menggantikan pemeriksaan REPLIKA saat unggah.',
        ];
        foreach ($pasteNotes as $index => $note) {
            $row = $index + 18;
            $sheet->mergeCells('A'.$row.':D'.$row);
            $this->text($sheet, 'A'.$row, $note);
            $sheet->getRowDimension($row)->setRowHeight(36);
        }
        $sheet->getStyle('A18:D23')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->setShowGridlines(false);
    }

    /** @param list<array{header: string, requirement: string, instruction: string, example: string, width: int}> $columns */
    private function writeDataSheet(Worksheet $sheet, UserRole $role, array $columns): void
    {
        $lastRow = self::MAX_ROWS + 1;
        foreach ($columns as $index => $column) {
            $letter = Coordinate::stringFromColumnIndex($index + 1);
            $this->text($sheet, $letter.'1', $column['header']);
            $sheet->getColumnDimension($letter)->setWidth($column['width']);
        }
        $this->header($sheet, 'A1:E1');
        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->freezePane('A2');
        $sheet->getStyle('A2:E'.$lastRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        $sheet->getStyle('A2:E'.$lastRow)->getProtection()->setLocked(Protection::PROTECTION_UNPROTECTED);
        $sheet->getStyle('A1:E1')->getProtection()->setLocked(Protection::PROTECTION_PROTECTED);
        $sheet->getProtection()->setSheet(true)
            ->setFormatCells(true)
            ->setFormatColumns(true)
            ->setFormatRows(true)
            ->setInsertRows(true)
            ->setInsertColumns(true)
            ->setDeleteRows(true)
            ->setDeleteColumns(true);

        $textColumns = $role === UserRole::Mahasiswa ? ['B', 'E'] : ['B', 'C', 'E'];
        foreach ($textColumns as $letter) {
            $this->protectTextInput($sheet, $letter, $lastRow);
        }

        if ($role === UserRole::Mahasiswa) {
            $sheet->getStyle('C2:C'.$lastRow)->getNumberFormat()->setFormatCode('0');
            $labels = array_map(fn (AcademicStatus $status): string => $status->label(), AcademicStatus::cases());
            $validation = new DataValidation;
            $validation->setType(DataValidation::TYPE_LIST)
                ->setErrorStyle(DataValidation::STYLE_STOP)
                ->setAllowBlank(false)
                ->setShowDropDown(true)
                ->setShowErrorMessage(true)
                ->setErrorTitle('Status akademik tidak valid')
                ->setError('Pilih salah satu status akademik dari daftar.')
                ->setFormula1('"'.implode(',', $labels).'"');
            $sheet->setDataValidation('D2:D'.$lastRow, $validation);
        }
    }

    private function protectTextInput(Worksheet $sheet, string $letter, int $lastRow): void
    {
        $cell = $letter.'2';
        $range = $cell.':'.$letter.$lastRow;

        $validation = new DataValidation;
        $validation->setType(DataValidation::TYPE_CUSTOM)
            ->setErrorStyle(DataValidation::STYLE_STOP)
            ->setAllowBlank(true)
            ->setShowInputMessage(true)
            ->setPromptTitle('Nomor sebagai teks')
            ->setPrompt('Ketik nomor asli atau gunakan Paste Special > Values dari sumber berupa teks.')
            ->setShowErrorMessage(true)
            ->setErrorTitle('Nomor harus berupa teks')
            ->setError('Masukkan ulang nomor asli sebagai teks. Jangan gunakan format Custom untuk menambah nol.')
            ->setFormula1('OR(ISBLANK('.$cell.'),ISTEXT('.$cell.'))');
        $sheet->setDataValidation($range, $validation);

        $conditional = new Conditional;
        $conditional->setConditionType(Conditional::CONDITION_EXPRESSION)
            ->addCondition(self::textWarningFormula($cell));
        $conditional->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FCE8E6');
        $conditional->getStyle()->getFont()->getColor()->setRGB('B91C1C');
        $sheet->setConditionalStyles($range, [$conditional]);
    }

    private function text(Worksheet $sheet, string $cell, string $value): void
    {
        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
    }

    private function header(Worksheet $sheet, string $range): void
    {
        $style = $sheet->getStyle($range);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('4D5E80');
        $style->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
    }
}
