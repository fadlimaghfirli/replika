<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends IndonesianFormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $profile = $user->activeProfile();
        $nimUnique = Rule::unique('mahasiswas', 'nim');
        $nidnUnique = Rule::unique('dosens', 'nidn');
        $nipUnique = Rule::unique('admins', 'nip');

        if ($profile !== null) {
            $nimUnique->ignore($profile->getKey());
            $nidnUnique->ignore($profile->getKey());
            $nipUnique->ignore($profile->getKey());
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if ($user->isMahasiswa()) {
            $rules['nim'] = [
                'required',
                'string',
                'max:30',
                $nimUnique,
            ];
            $rules['angkatan'] = ['required', 'digits:4', 'integer', 'between:1901,2155'];
        } elseif ($user->isDosen()) {
            $rules['nidn'] = [
                'required',
                'string',
                'max:30',
                $nidnUnique,
            ];
            $rules['bidang_riset'] = ['nullable', 'string', 'max:255'];
        } elseif ($user->isAdmin()) {
            $rules['nip'] = [
                'required',
                'string',
                'max:30',
                $nipUnique,
            ];
        }

        return $rules;
    }
}
