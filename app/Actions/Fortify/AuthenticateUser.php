<?php

namespace App\Actions\Fortify;

use App\Enums\AcademicStatus;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\LecturerProfile;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class AuthenticateUser
{
    public function __invoke(Request $request): ?User
    {
        $identity = $request->input(Fortify::username());
        $password = $request->input('password');

        if (! is_string($identity) || ! is_string($password) || mb_strlen($identity) > 255) {
            return null;
        }

        $user = $this->findByIdentity(trim($identity));

        if ($user === null) {
            // Lakukan pekerjaan hashing juga ketika identitas tidak ditemukan.
            Hash::make(Str::random(32));

            return null;
        }

        if (! Hash::check($password, $user->getAuthPassword()) || ! $this->allowsAccess($user)) {
            return null;
        }

        if (Hash::needsRehash($user->getAuthPassword())) {
            $user->forceFill(['password' => Hash::make($password)])->save();
        }

        return $user;
    }

    public function allowsAccess(User $user): bool
    {
        if ($user->account_status !== AccountStatus::Active) {
            return false;
        }

        return $user->role !== UserRole::Mahasiswa
            || ! $user->studentProfile()->where('academic_status', AcademicStatus::Inactive->value)->exists();
    }

    public function findByIdentity(string $identity): ?User
    {
        if (str_contains($identity, '@')) {
            return User::query()
                ->where('role', UserRole::Admin->value)
                ->where('email', Str::lower($identity))
                ->first();
        }

        // Jangan konversi ke integer. Angka nol di depan merupakan bagian identitas.
        if (! preg_match('/^[0-9]{1,32}$/D', $identity)) {
            return null;
        }

        $student = StudentProfile::query()->where('nim', $identity)->first();
        $lecturer = LecturerProfile::query()->where('nidn', $identity)->first();

        // Tolak data ambigu, termasuk hasil impor yang melompati event Eloquent.
        if ($student !== null && $lecturer !== null) {
            return null;
        }

        if ($student !== null) {
            return User::query()->where('role', UserRole::Mahasiswa->value)->find($student->user_id);
        }

        if ($lecturer !== null) {
            return User::query()->where('role', UserRole::Dosen->value)->find($lecturer->user_id);
        }

        return null;
    }
}
