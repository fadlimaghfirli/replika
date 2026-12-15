<?php

namespace App\Http\Requests\Mahasiswa;

use App\Http\Requests\IndonesianFormRequest;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePublikasiRequest extends IndonesianFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $publikasi = $this->route('publikasi');

        return $user instanceof User
            && $user->isMahasiswa()
            && $publikasi instanceof Publikasi
            && $publikasi->status_validasi !== 'approved'
            && $publikasi->authors()->where('user_id', $user->id)->exists();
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
            'authors' => ['required', 'array', 'min:1', 'max:255'],
            'authors.*.user_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where(
                    fn ($query) => $query->whereIn('role', ['mahasiswa', 'dosen']),
                ),
            ],
            'authors.*.urutan_author' => ['required', 'integer', 'min:1', 'max:255'],
            'dokumens' => ['sometimes', 'array'],
            'dokumens.*.file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'dokumens.*.tipe_dokumen' => [
                'required',
                Rule::in(['naskah_artikel', 'letter_of_acceptance', 'lampiran']),
            ],
            'deleted_dokumen_ids' => ['sometimes', 'array'],
            'deleted_dokumen_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('dokumen_publikasis', 'id')->where(
                    fn ($query) => $query->where('publikasi_id', $this->route('publikasi')->id),
                ),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'array' => 'Kolom :attribute harus berupa daftar yang valid.',
            'distinct' => 'Kolom :attribute tidak boleh duplikat.',
            'exists' => 'Pilihan pada :attribute tidak valid.',
            'file' => ':attribute harus berupa berkas.',
            'in' => 'Pilihan :attribute tidak valid.',
            'max.array' => 'Kolom :attribute tidak boleh memiliki lebih dari :max item.',
            'max.numeric' => 'Kolom :attribute maksimal bernilai :max.',
            'min.array' => 'Kolom :attribute harus memiliki minimal :min item.',
            'min.numeric' => 'Kolom :attribute minimal bernilai :min.',
            'url' => 'Kolom :attribute harus berupa URL yang valid.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $authorIds = array_map(
                    'intval',
                    array_column($this->input('authors', []), 'user_id'),
                );

                if (! in_array((int) $this->user()->id, $authorIds, true)) {
                    $validator->errors()->add(
                        'authors',
                        'Anda harus tetap tercatat sebagai salah satu penulis publikasi.',
                    );
                }

                $publikasi = $this->route('publikasi');
                $existingDocuments = $publikasi->dokumenPublikasis()->count();
                $deletedDocuments = count($this->input('deleted_dokumen_ids', []));
                $newDocuments = count($this->input('dokumens', []));

                if ($existingDocuments - $deletedDocuments + $newDocuments < 1) {
                    $validator->errors()->add(
                        'dokumens',
                        'Publikasi harus memiliki minimal satu dokumen PDF.',
                    );
                }
            },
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
            'authors' => 'daftar penulis',
            'authors.*.user_id' => 'penulis',
            'authors.*.urutan_author' => 'urutan penulis',
            'dokumens' => 'dokumen',
            'dokumens.*.file' => 'berkas PDF',
            'dokumens.*.tipe_dokumen' => 'jenis dokumen',
            'deleted_dokumen_ids' => 'dokumen yang dihapus',
        ];
    }
}
