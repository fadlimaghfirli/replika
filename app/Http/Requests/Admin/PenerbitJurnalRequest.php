<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\IndonesianFormRequest;

class PenerbitJurnalRequest extends IndonesianFormRequest
{
    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama_jurnal' => ['required', 'string', 'max:255'],
            'akreditasi' => ['nullable', 'string', 'max:50'],
            'institusi' => ['nullable', 'string', 'max:255'],
        ];
    }
}
