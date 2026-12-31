<?php

namespace App\Actions\Admin;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Throwable;

class ExecuteUserSpreadsheetImport
{
    public function __construct(private ManageAcademicUser $users, private UserImportPreviewStore $store) {}

    /** @return array{created: int, pending: int, inactive: int, duplicate: int, invalid: int, total: int, report: string|null} */
    public function run(Request $request, string $id): array
    {
        try {
            $result = DB::transaction(function () use ($request, $id): array {
                // Kunci yang sama dengan pembuatan pengguna manual, sebelum membaca snapshot DB.
                User::query()->where('role', UserRole::Admin->value)->lockForUpdate()->firstOrFail();
                $preview = $this->store->get($request, $id);
                // Payload ini hanya berasal dari preview server yang terenkripsi dan terautentikasi.
                /** @var list<array{row: int, data: array<string, mixed>, status: string, errors: array<string, list<string>>}> $rows */
                $rows = $preview['rows'];
                $valid = array_filter($rows, fn (array $row): bool => $row['status'] === 'valid');
                abort_if($valid === [], 422, 'Tidak ada baris valid untuk diimpor.');

                // Jangan mengubah keputusan preview secara diam-diam ketika database berubah.
                foreach ($valid as $row) {
                    $this->users->validateNew($row['data']);
                }
                $skipped = array_values(array_filter($rows, fn (array $row): bool => $row['status'] !== 'valid'));
                $report = $skipped === [] ? null : $this->report($skipped);
                $pending = 0;
                $inactive = 0;
                foreach ($valid as $row) {
                    $user = $this->users->save($row['data']);
                    if ($user->account_status === AccountStatus::Inactive) {
                        $inactive++;
                    } else {
                        $pending++;
                    }
                }

                return [
                    'created' => count($valid), 'pending' => $pending, 'inactive' => $inactive,
                    'duplicate' => count(array_filter($skipped, fn (array $row): bool => $row['status'] === 'duplicate')),
                    'invalid' => count(array_filter($skipped, fn (array $row): bool => $row['status'] === 'invalid')),
                    'total' => count($rows), 'report' => $report,
                ];
            });
        } catch (ValidationException|UniqueConstraintViolationException) {
            abort(409, 'Data pengguna berubah sejak pratinjau. Tidak ada akun dari impor ini yang dibuat. Unggah ulang file.');
        }

        // Setelah commit saja; kegagalan pembersihan tidak boleh menyatakan impor gagal.
        try {
            $this->store->discard($request, $id);
        } catch (Throwable $exception) {
            report($exception);
        }

        return $result;
    }

    /** @param list<array{row: int, data: array<string, mixed>, status: string, errors: array<string, list<string>>}> $rows */
    private function report(array $rows): string
    {
        $book = new Spreadsheet;
        $path = tempnam(sys_get_temp_dir(), 'replika-report-');
        if ($path === false) {
            throw new RuntimeException('Tidak dapat membuat laporan impor.');
        }
        try {
            $book->getDefaultStyle()->getFont()->setName('Nunito')->setSize(11);
            $sheet = $book->getActiveSheet()->setTitle('Baris dilewati');
            $headers = ['Baris Excel', 'Kategori', 'Nama', 'NIM', 'NIDN', 'NIP', 'Email', 'Angkatan', 'Status Akademik', 'No. WhatsApp', 'Catatan Validasi'];
            $sheet->fromArray($headers, null, 'A1');
            $sheet->getStyle('A1:K1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $sheet->getStyle('A1:K1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF4D5E80');
            $sheet->freezePane('A2');
            foreach ($headers as $index => $header) {
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index + 1))->setWidth($index === 10 ? 85 : 32);
            }
            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $sheet->setCellValue('A'.$line, $row['row']);
                $sheet->setCellValueExplicit('B'.$line, $row['status'] === 'duplicate' ? 'Duplikat' : 'Bermasalah', DataType::TYPE_STRING);
                foreach (['name', 'nim', 'nidn', 'nip', 'email', 'cohort_year', 'academic_status', 'whatsapp_number'] as $offset => $field) {
                    $value = $row['data'][$field] ?? null;
                    $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($offset + 3).$line, is_scalar($value) ? mb_substr((string) $value, 0, 32000) : '', DataType::TYPE_STRING);
                }
                $messages = [];
                foreach ($row['errors'] as $field => $errors) {
                    $messages[] = $field.': '.implode(' ', $errors);
                }
                $sheet->setCellValueExplicit('K'.$line, mb_substr(implode("\n", $messages), 0, 32000), DataType::TYPE_STRING);
            }
            $sheet->getStyle('K2:K'.(count($rows) + 1))->getAlignment()->setWrapText(true);
            $sheet->setAutoFilter('A1:K'.(count($rows) + 1));
            (new Xlsx($book))->save($path);
            $contents = file_get_contents($path);
            if ($contents === false) {
                throw new RuntimeException('Tidak dapat membaca laporan impor.');
            }

            return base64_encode($contents);
        } finally {
            $book->disconnectWorksheets();
            unlink($path);
        }
    }
}
