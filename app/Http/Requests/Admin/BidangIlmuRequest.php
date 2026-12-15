<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\IndonesianFormRequest;
use App\Models\BidangIlmu;
use Illuminate\Validation\Rule;

class BidangIlmuRequest extends IndonesianFormRequest
{
    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        $bidangIlmu = $this->route('bidangIlmu');
        $uniqueName = Rule::unique('bidang_ilmus', 'nama_bidang');
        $uniqueCode = Rule::unique('bidang_ilmus', 'kode');

        if ($bidangIlmu instanceof BidangIlmu) {
            $uniqueName->ignore($bidangIlmu->id);
            $uniqueCode->ignore($bidangIlmu->id);
        }

        return [
            'nama_bidang' => [
                'required',
                'string',
                'max:150',
                $uniqueName,
            ],
            'kode' => [
                'nullable',
                'string',
                'max:20',
                $uniqueCode,
            ],
        ];
    }
}
