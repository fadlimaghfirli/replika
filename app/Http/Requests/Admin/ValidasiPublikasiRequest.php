<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\IndonesianFormRequest;

class ValidasiPublikasiRequest extends IndonesianFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'status_validasi' => ['required', 'in:approved,revisi'],
            'catatan' => ['required_if:status_validasi,revisi', 'nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status_validasi' => 'keputusan validasi',
            'catatan' => 'catatan evaluasi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'in' => 'Keputusan validasi harus berupa persetujuan atau revisi.',
            'required_if' => 'Catatan evaluasi wajib diisi saat publikasi dikembalikan untuk revisi.',
        ];
    }
}
