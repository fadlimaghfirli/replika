<?php

namespace App\Actions\Admin;

use App\Enums\UserRole;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use Throwable;
use ZipArchive;

class UserSpreadsheetImportReader
{
    private const MAX_UNCOMPRESSED = 20 * 1024 * 1024;

    /** @return list<array{row: int, data: array<string, mixed>, errors: array<string, list<string>>}> */
    public function read(string $path, UserRole $role): array
    {
        $this->checkArchive($path);
        $student = $role === UserRole::Mahasiswa;
        $name = $student ? 'Data Mahasiswa' : 'Data Dosen';
        $headers = $student
            ? ['Nama Lengkap', 'NIM', 'Angkatan', 'Status Akademik', 'No. WhatsApp']
            : ['Nama Lengkap', 'NIDN', 'NIP', 'Email Institusi', 'No. WhatsApp'];
        $fields = $student
            ? ['name', 'nim', 'cohort_year', 'academic_status', 'whatsapp_number']
            : ['name', 'nidn', 'nip', 'email', 'whatsapp_number'];

        try {
            $reader = new Xlsx;
            if (! $reader->canRead($path)) {
                $this->invalid('File bukan workbook XLSX yang valid.');
            }
            $info = $reader->listWorksheetInfo($path);
            $names = array_column($info, 'worksheetName');
            sort($names);
            $expected = [$name, 'Petunjuk'];
            sort($expected);
            if ($names !== $expected) {
                $this->invalid('Gunakan template sesuai jenis pengguna dengan dua worksheet resmi.');
            }
            foreach ($info as $item) {
                if ($item['totalRows'] > UserSpreadsheetTemplate::MAX_ROWS + 1 || $item['totalColumns'] > 5) {
                    $this->invalid('Worksheet melebihi batas 1.000 baris data atau lima kolom.');
                }
            }
            $reader->setReadDataOnly(true)->setReadEmptyCells(false)->setLoadSheetsOnly($name);
            $book = $reader->load($path);
            try {
                $sheet = $book->getSheetByName($name);
                if ($sheet === null) {
                    $this->invalid('Worksheet data tidak ditemukan.');
                }
                foreach ($headers as $index => $header) {
                    $cell = $sheet->getCell([$index + 1, 1]);
                    if ($cell->getDataType() === DataType::TYPE_FORMULA || $cell->getValue() !== $header) {
                        $this->invalid('Header atau urutan kolom tidak sesuai template resmi.');
                    }
                }
                $rows = [];
                $last = $sheet->getHighestDataRow();
                if ($last > UserSpreadsheetTemplate::MAX_ROWS + 1 || ! in_array($sheet->getHighestDataColumn(), ['A', 'B', 'C', 'D', 'E'], true)) {
                    $this->invalid('Data melebihi batas template.');
                }
                for ($row = 2; $row <= $last; $row++) {
                    $data = ['role' => $role->value];
                    $errors = [];
                    $nonempty = false;
                    foreach ($fields as $index => $field) {
                        $cell = $sheet->getCell([$index + 1, $row]);
                        $value = $cell->getValue();
                        if ($value === null || (is_string($value) && trim($value) === '')) {
                            $data[$field] = null;

                            continue;
                        }
                        $nonempty = true;
                        if (in_array($cell->getDataType(), [DataType::TYPE_FORMULA, DataType::TYPE_ERROR, DataType::TYPE_BOOL], true)) {
                            $errors[$field][] = 'Formula, nilai logika, dan error Excel tidak diperbolehkan.';
                            $data[$field] = null;

                            continue;
                        }
                        if ($value instanceof RichText) {
                            $value = $value->getPlainText();
                        }
                        if ($field === 'cohort_year' && (is_int($value) || (is_float($value) && floor($value) === $value))) {
                            $value = (string) $value;
                        }
                        if ($field !== 'cohort_year' && $cell->getDataType() === DataType::TYPE_NUMERIC) {
                            $errors[$field][] = in_array($field, ['nim', 'nidn', 'nip', 'whatsapp_number'], true)
                                ? 'Nomor tersimpan sebagai angka. Salin ulang nomor asli sebagai teks (Paste Special > Values dari sumber teks), atau ketik dengan apostrof. Nol di depan, tanda +, dan digit yang hilang tidak dapat ditebak.'
                                : 'Sel numerik tidak diizinkan. Masukkan ulang data asli dalam format teks.';
                            $data[$field] = null;

                            continue;
                        }
                        if (! is_string($value)) {
                            $errors[$field][] = 'Gunakan format teks asli; nomor yang sudah berubah tidak dapat dipulihkan.';
                            $data[$field] = null;

                            continue;
                        }
                        $value = trim($value);
                        if (mb_strlen($value) > 255) {
                            $errors[$field][] = 'Isi sel melebihi 255 karakter.';
                            $data[$field] = null;

                            continue;
                        }
                        $data[$field] = in_array($field, ['email', 'academic_status'], true) ? mb_strtolower($value) : $value;
                    }
                    if ($nonempty) {
                        $rows[] = ['row' => $row, 'data' => $data, 'errors' => $errors];
                    }
                }
                if ($rows === []) {
                    $this->invalid('Worksheet data masih kosong.');
                }

                return $rows;
            } finally {
                $book->disconnectWorksheets();
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            $this->invalid('Workbook tidak dapat dibaca. Gunakan template XLSX resmi yang tidak rusak.');
        }
    }

    private function checkArchive(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            $this->invalid('File bukan arsip XLSX yang valid.');
        }
        try {
            if ($zip->numFiles > 150 || $zip->locateName('[Content_Types].xml') === false || $zip->locateName('xl/workbook.xml') === false) {
                $this->invalid('Struktur arsip XLSX tidak didukung.');
            }
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if ($stat === false) {
                    $this->invalid('Arsip XLSX rusak.');
                }
                $name = $stat['name'];
                $total += $stat['size'];
                if ($total > self::MAX_UNCOMPRESSED || $stat['encryption_method'] !== 0) {
                    $this->invalid('Ukuran hasil dekompresi terlalu besar atau arsip terenkripsi.');
                }
                if (preg_match('~(^/|\\\\|(?:^|/)\.\.(?:/|$)|^xl/(?:externalLinks|drawings|embeddings|activeX|vba))~i', $name) === 1) {
                    $this->invalid('Workbook memuat komponen yang tidak diizinkan.');
                }
                if (preg_match('~^xl/worksheets/[^/]+\.xml$~i', $name) === 1) {
                    $xml = $zip->getFromIndex($i);
                    if ($xml === false) {
                        $this->invalid('Worksheet rusak.');
                    }
                    $this->checkWorksheetXml($xml);
                }
                if (str_ends_with($name, '.rels')) {
                    $xml = $zip->getFromIndex($i);
                    if ($xml === false || str_contains($xml, "\0") || preg_match('/<!DOCTYPE|<!ENTITY|TargetMode\s*=\s*["\']External["\']/i', $xml) === 1) {
                        $this->invalid('Tautan eksternal atau deklarasi XML tidak diizinkan.');
                    }
                    $document = new \DOMDocument;
                    if (! @$document->loadXML($xml, LIBXML_NONET)) {
                        $this->invalid('Relasi workbook tidak valid.');
                    }
                    foreach ($document->getElementsByTagNameNS('*', 'Relationship') as $relation) {
                        $target = $relation->getAttribute('Target');
                        if (strcasecmp($relation->getAttribute('TargetMode'), 'External') === 0 || str_contains($target, '\\') || preg_match('~^[a-z][a-z0-9+.-]*:|^//~i', $target) === 1) {
                            $this->invalid('Tautan eksternal tidak diizinkan.');
                        }
                    }
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function checkWorksheetXml(string $xml): void
    {
        if (str_contains($xml, "\0") || preg_match('/<!DOCTYPE|<!ENTITY/i', $xml) === 1) {
            $this->invalid('Deklarasi XML tidak diizinkan.');
        }
        $reader = new \XMLReader;
        if (! @$reader->XML($xml, null, LIBXML_NONET)) {
            $this->invalid('Worksheet tidak valid.');
        }
        try {
            $cells = 0;
            $rows = 0;
            while (@$reader->read()) {
                if ($reader->nodeType !== \XMLReader::ELEMENT) {
                    continue;
                }
                if ($reader->localName === 'row') {
                    $rows++;
                    $number = $reader->getAttribute('r');
                    if ($rows > UserSpreadsheetTemplate::MAX_ROWS + 1 || ($number !== null && (! ctype_digit($number) || (int) $number < 1 || (int) $number > UserSpreadsheetTemplate::MAX_ROWS + 1))) {
                        $this->invalid('Worksheet melebihi batas baris template.');
                    }
                }
                if ($reader->localName === 'c') {
                    $cells++;
                    $coordinate = $reader->getAttribute('r');
                    if ($cells > (UserSpreadsheetTemplate::MAX_ROWS + 1) * 5 || $coordinate === null || preg_match('/^[A-E]([1-9][0-9]{0,3})$/D', $coordinate, $matches) !== 1 || (int) $matches[1] > UserSpreadsheetTemplate::MAX_ROWS + 1) {
                        $this->invalid('Worksheet memuat sel di luar rentang A1:E1001.');
                    }
                }
                if ($reader->localName === 'conditionalFormatting') {
                    $this->checkTextWarning($reader->readOuterXml());
                }
            }
        } finally {
            $reader->close();
        }
    }

    // Hanya penanda visual nomor resmi; tidak mengizinkan formula conditional formatting lain.
    private function checkTextWarning(string $xml): void
    {
        $document = new \DOMDocument;
        if (! @$document->loadXML($xml, LIBXML_NONET) || $document->documentElement === null) {
            $this->invalid('Conditional formatting tidak valid. Gunakan template resmi REPLIKA.');
        }
        $root = $document->documentElement;
        $range = str_replace('$', '', $root->getAttribute('sqref'));
        $last = UserSpreadsheetTemplate::MAX_ROWS + 1;
        $allowed = ['B2:B'.$last => 'B2', 'C2:C'.$last => 'C2', 'E2:E'.$last => 'E2'];
        if (! isset($allowed[$range])) {
            $this->invalid('Rentang conditional formatting tidak sesuai template resmi REPLIKA.');
        }
        $rules = $root->getElementsByTagNameNS('*', 'cfRule');
        $rule = $rules->item(0);
        $formulas = $root->getElementsByTagNameNS('*', 'formula');
        $formula = $formulas->item(0);
        if ($rules->length !== 1 || $rule === null || $rule->getAttribute('type') !== 'expression'
            || $formulas->length !== 1 || $formula === null || $formula->parentNode !== $rule
            || $root->getElementsByTagName('*')->length !== 2
            || ltrim(trim($formula->textContent), '=') !== UserSpreadsheetTemplate::textWarningFormula($allowed[$range])) {
            $this->invalid('Conditional formatting selain penanda nomor resmi REPLIKA tidak diizinkan.');
        }
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
