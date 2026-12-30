<?php

namespace App\Actions\Admin;

use App\Enums\UserRole;
use Illuminate\Validation\ValidationException;

class UserSpreadsheetPreview
{
    public function __construct(private ManageAcademicUser $users) {}

    /**
     * @param  list<array{row: int, data: array<string, mixed>, errors: array<string, list<string>>}>  $rows
     * @return array{summary: array{total: int, valid: int, duplicate: int, invalid: int}, rows: list<array{row: int, data: array<string, mixed>, status: string, errors: array<string, list<string>>}>}
     */
    public function build(array $rows): array
    {
        $keys = [];
        foreach ($rows as $item) {
            foreach ($this->keys($item['data']) as $key) {
                $keys[$key][] = $item['row'];
            }
        }
        $summary = ['total' => count($rows), 'valid' => 0, 'duplicate' => 0, 'invalid' => 0];
        $result = [];
        foreach ($rows as $item) {
            $errors = $item['errors'];
            $invalid = $errors !== [];
            $duplicate = false;
            $data = $item['data'];
            try {
                $data = $this->users->validateNew($data);
            } catch (ValidationException $exception) {
                $failed = $exception->validator->failed();
                foreach ($exception->errors() as $field => $messages) {
                    if (isset($failed[$field]['Unique'])) {
                        $duplicate = true;
                    }
                    if (! isset($failed[$field]['Unique']) || count($failed[$field]) > 1) {
                        $invalid = true;
                    }
                    // Reader sudah menjelaskan penyebab data kosong, jangan ulangi pesan wajib.
                    if (isset($item['errors'][$field])) {
                        continue;
                    }
                    // Email mahasiswa dibentuk dari NIM, bukan kolom yang harus diisi admin.
                    if ($field === 'email' && ($item['data']['role'] ?? null) === UserRole::Mahasiswa->value
                        && isset($failed['nim']) && (isset($failed['email']['Required']) || isset($failed['email']['Email']))) {
                        continue;
                    }
                    $errors[$field] = array_values(array_unique([...($errors[$field] ?? []), ...$messages]));
                }
            }
            foreach ($this->keys($item['data']) as $field => $key) {
                if (count($keys[$key]) > 1) {
                    $duplicate = true;
                    $errors[$field][] = 'Duplikat dalam file pada baris '.implode(', ', array_slice($keys[$key], 0, 10)).(count($keys[$key]) > 10 ? ' dan baris lainnya.' : '.');
                }
            }
            $status = $invalid ? 'invalid' : ($duplicate ? 'duplicate' : 'valid');
            $summary[$status]++;
            $result[] = ['row' => $item['row'], 'data' => $data, 'status' => $status, 'errors' => $errors];
        }

        return ['summary' => $summary, 'rows' => $result];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private function keys(array $data): array
    {
        $student = ($data['role'] ?? null) === UserRole::Mahasiswa->value;
        $field = $student ? 'nim' : 'nidn';
        $identity = $data[$field] ?? null;
        $keys = [];
        if (is_string($identity) && preg_match('/^[0-9]{1,32}$/D', $identity) === 1) {
            $keys[$field] = 'identity:'.$identity;
            if ($student) {
                $keys['email'] = 'email:'.$identity.'@student.trunojoyo.ac.id';
            }
        }
        if (! $student) {
            foreach (['email', 'nip'] as $field) {
                $value = $data[$field] ?? null;
                if (is_string($value) && $value !== '') {
                    $keys[$field] = $field.':'.mb_strtolower($value);
                }
            }
        }

        return $keys;
    }
}
