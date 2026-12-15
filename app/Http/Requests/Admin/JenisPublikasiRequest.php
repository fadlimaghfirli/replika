<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\IndonesianFormRequest;
use App\Models\JenisPublikasi;
use Illuminate\Validation\Rule;

class JenisPublikasiRequest extends IndonesianFormRequest
{
    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        $jenisPublikasi = $this->route('jenisPublikasi');
        $uniqueName = Rule::unique('jenis_publikasis', 'nama_jenis');

        if ($jenisPublikasi instanceof JenisPublikasi) {
            $uniqueName->ignore($jenisPublikasi->id);
        }

        return [
            'nama_jenis' => [
                'required',
                'string',
                'max:100',
                $uniqueName,
            ],
        ];
    }
}
