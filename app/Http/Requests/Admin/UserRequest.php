<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\IndonesianFormRequest;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends IndonesianFormRequest
{
    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->route('user');
        $isCreating = ! $user instanceof User;
        $role = $this->input('role');
        $mahasiswa = $user instanceof User ? $user->mahasiswa : null;
        $dosen = $user instanceof User ? $user->dosen : null;
        $admin = $user instanceof User ? $user->admin : null;
        $uniqueEmail = Rule::unique('users', 'email');
        $uniqueNim = Rule::unique('mahasiswas', 'nim');
        $uniqueNidn = Rule::unique('dosens', 'nidn');
        $uniqueNip = Rule::unique('admins', 'nip');

        if ($user instanceof User) {
            $uniqueEmail->ignore($user->id);
        }

        if ($mahasiswa !== null) {
            $uniqueNim->ignore($mahasiswa->id);
        }

        if ($dosen !== null) {
            $uniqueNidn->ignore($dosen->id);
        }

        if ($admin !== null) {
            $uniqueNip->ignore($admin->id);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                $uniqueEmail,
            ],
            'role' => ['required', Rule::in(['admin', 'dosen', 'mahasiswa'])],
            'password' => [
                $isCreating ? 'required' : 'nullable',
                'string',
                Password::defaults(),
                'confirmed',
            ],
            'nip' => [
                Rule::requiredIf($role === 'admin'),
                'nullable',
                'string',
                'max:30',
                $uniqueNip,
            ],
            'nidn' => [
                Rule::requiredIf($role === 'dosen'),
                'nullable',
                'string',
                'max:30',
                $uniqueNidn,
            ],
            'bidang_riset' => ['nullable', 'string', 'max:255'],
            'nim' => [
                Rule::requiredIf($role === 'mahasiswa'),
                'nullable',
                'string',
                'max:30',
                $uniqueNim,
            ],
            'angkatan' => [
                Rule::requiredIf($role === 'mahasiswa'),
                'nullable',
                'digits:4',
                'integer',
                'between:1901,2155',
            ],
        ];
    }
}
