<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\IndonesianFormRequest;

class UpdatePublikasiRequest extends IndonesianFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:500'],
            'abstrak' => ['required', 'string'],
            'kata_kunci' => ['required', 'string', 'max:255'],
            'bidang_ilmu_id' => ['required', 'integer', 'exists:bidang_ilmus,id'],
            'jenis_publikasi_id' => ['required', 'integer', 'exists:jenis_publikasis,id'],
            'penerbit_jurnal_id' => ['nullable', 'integer', 'exists:penerbit_jurnals,id'],
            'doi' => ['nullable', 'string', 'max:150'],
            'url_publikasi' => ['nullable', 'url', 'max:500'],
            'tahun_terbit' => [
                'required',
                'integer',
                'digits:4',
                'min:2000',
                'max:'.(now()->year + 1),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'judul' => 'judul',
            'abstrak' => 'abstrak',
            'kata_kunci' => 'kata kunci',
            'bidang_ilmu_id' => 'bidang ilmu',
            'jenis_publikasi_id' => 'jenis publikasi',
            'penerbit_jurnal_id' => 'penerbit jurnal',
            'doi' => 'DOI',
            'url_publikasi' => 'URL publikasi',
            'tahun_terbit' => 'tahun terbit',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'exists' => 'Pilihan pada :attribute tidak valid.',
            'max.numeric' => 'Kolom :attribute maksimal bernilai :max.',
            'url' => 'Kolom :attribute harus berupa URL yang valid.',
        ];
    }
}
