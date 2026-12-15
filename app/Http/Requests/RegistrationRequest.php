<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegistrationRequest extends IndonesianFormRequest
{
    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'nim' => ['required', 'string', 'max:30', Rule::unique('mahasiswas', 'nim')],
            'angkatan' => ['required', 'digits:4', 'integer', 'between:1901,2155'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }
}
