<?php

namespace App\Actions\Admin;

use App\Enums\AcademicStatus;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManageAcademicUser
{
    /** @param array<string, mixed> $input */
    public function save(array $input, ?int $id = null): User
    {
        return DB::transaction(function () use ($input, $id): User {
            // Satu admin. Serialisasi pemeriksaan nomor login di dua tabel profil.
            User::query()->where('role', UserRole::Admin->value)->lockForUpdate()->firstOrFail();

            $user = $id === null ? new User : $this->target($id);
            $data = $this->validateData($input, $user);
            $student = $data['role'] === UserRole::Mahasiswa->value;
            $inactive = $student && $data['academic_status'] === AcademicStatus::Inactive->value;

            if (! $user->exists) {
                $user->role = UserRole::from($data['role']);
                $user->account_status = AccountStatus::PendingActivation;
                $user->password = Str::random(64);
            } elseif ($inactive || $this->identityChanged($user, $data)) {
                // Batalkan token dengan email asli sebelum menyimpan email yang baru.
                $this->revokeAccess($user);
            }

            if ($inactive) {
                $user->account_status = AccountStatus::Inactive;
            }

            $user->name = $data['name'];
            $user->email = $data['email'];
            if (array_key_exists('whatsapp_number', $data)) {
                $user->whatsapp_number = $data['whatsapp_number'];
            }
            $user->save();

            if ($student) {
                $user->studentProfile()->updateOrCreate([], [
                    'nim' => $data['nim'],
                    'cohort_year' => $data['cohort_year'],
                    'academic_status' => $data['academic_status'],
                ]);
            } else {
                $user->lecturerProfile()->updateOrCreate([], array_intersect_key($data, ['nidn' => true, 'nip' => true]));
            }

            return $user->refresh();
        }, 3);
    }

    /**
     * Validasi calon akun tanpa membuat pengguna atau mengirim notifikasi.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function validateNew(array $input): array
    {
        return $this->validateData($input, new User);
    }

    public function setEnabled(int $id, bool $enabled): AccountStatus
    {
        return DB::transaction(function () use ($id, $enabled): AccountStatus {
            $user = $this->target($id);

            if ($enabled) {
                if ($user->studentProfile?->academic_status === AcademicStatus::Inactive) {
                    throw ValidationException::withMessages([
                        'enabled' => 'Ubah status akademik menjadi aktif atau alumni terlebih dahulu.',
                    ]);
                }

                $user->account_status = $user->email_verified_at === null
                    ? AccountStatus::PendingActivation
                    : AccountStatus::Active;
            } else {
                $this->revokeAccess($user);
                $user->account_status = AccountStatus::Inactive;
            }

            $user->save();

            return $user->account_status;
        }, 3);
    }

    private function target(int $id): User
    {
        return User::query()
            ->whereIn('role', [UserRole::Mahasiswa->value, UserRole::Dosen->value])
            ->lockForUpdate()->findOrFail($id);
    }

    private function revokeAccess(User $user): void
    {
        $user->setRememberToken(Str::random(60));
        Password::deleteToken($user);
        DB::table('account_email_links')->where('user_id', $user->id)->delete();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table((string) config('session.table', 'sessions'))
                ->where('user_id', $user->id)->delete();
        }
    }

    /** @param array<string, mixed> $data */
    private function identityChanged(User $user, array $data): bool
    {
        return $user->email !== $data['email']
            || ($user->role === UserRole::Mahasiswa && $user->studentProfile?->nim !== $data['nim'])
            || ($user->role === UserRole::Dosen && $user->lecturerProfile?->nidn !== $data['nidn']);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function validateData(array $input, User $user): array
    {
        $roles = $user->exists ? [$user->role->value] : [UserRole::Mahasiswa->value, UserRole::Dosen->value];
        $student = ($input['role'] ?? null) === UserRole::Mahasiswa->value;
        $number = ['bail', 'required', 'string', 'regex:/^[0-9]{1,32}$/D'];
        $uniqueEmail = Rule::unique('users', 'email');
        $uniqueNim = Rule::unique('student_profiles', 'nim');
        $uniqueNidn = Rule::unique('lecturer_profiles', 'nidn');
        $uniqueNip = Rule::unique('lecturer_profiles', 'nip');

        if ($user->exists) {
            $uniqueEmail->ignore($user);
            $uniqueNim->ignore($user->id, 'user_id');
            $uniqueNidn->ignore($user->id, 'user_id');
            $uniqueNip->ignore($user->id, 'user_id');
        }

        if (is_string($input['email'] ?? null)) {
            $input['email'] = Str::lower(trim($input['email']));
        }

        if ($student && is_string($input['nim'] ?? null)) {
            $derived = $input['nim'].'@student.trunojoyo.ac.id';
            if (isset($input['email']) && $input['email'] !== $derived) {
                throw ValidationException::withMessages(['email' => 'Email mahasiswa harus sesuai dengan NIM.']);
            }
            $input['email'] = $derived;
        }

        $rules = [
            'role' => ['required', 'string', Rule::in($roles)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'string', 'max:255', 'email', $uniqueEmail, Rule::unique('users', 'recovery_email')],
            'whatsapp_number' => ['nullable', 'string', 'regex:/^\+?[0-9]{8,15}$/D'],
        ];

        foreach (['account_status', 'password', 'email_verified_at', 'recovery_email', 'recovery_email_verified_at', 'user_id', 'remember_token', 'admin_slot'] as $field) {
            $rules[$field] = ['missing'];
        }

        if ($student) {
            $rules['nim'] = [...$number, $uniqueNim, Rule::unique('lecturer_profiles', 'nidn')];
            $rules['cohort_year'] = ['required', 'integer', 'digits:4', 'min:1000', 'max:'.now()->year];
            $rules['academic_status'] = ['required', Rule::enum(AcademicStatus::class)];
            $rules['nidn'] = $rules['nip'] = ['prohibited'];
        } else {
            $rules['email'][] = 'ends_with:@trunojoyo.ac.id';
            $rules['nidn'] = [...$number, $uniqueNidn, Rule::unique('student_profiles', 'nim')];
            $rules['nip'] = ['nullable', 'string', 'regex:/^[0-9]{1,32}$/D', $uniqueNip];
            $rules['nim'] = $rules['cohort_year'] = $rules['academic_status'] = ['prohibited'];
        }

        $data = Validator::make($input, $rules, [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'unique' => ':attribute sudah digunakan.',
            'role.in' => 'Pilih mahasiswa atau dosen. Peran akun lama tidak dapat diubah.',
            'email.email' => 'Alamat email tidak valid.',
            'email.ends_with' => 'Gunakan alamat dosen dengan domain @trunojoyo.ac.id.',
            'regex' => ':attribute harus berupa angka, maksimal 32 digit.',
            'whatsapp_number.regex' => 'Gunakan 8 hingga 15 digit dengan tanda + opsional di awal.',
            'academic_status.enum' => 'Pilih status aktif, alumni, atau nonaktif.',
            'cohort_year.digits' => 'Gunakan empat digit tahun angkatan.',
            'cohort_year.max' => 'Tahun angkatan tidak boleh melebihi tahun ini.',
            'missing' => ':attribute tidak dapat diatur melalui formulir ini.',
            'prohibited' => ':attribute tidak sesuai dengan peran ini.',
        ], [
            'name' => 'Nama', 'role' => 'Peran', 'nim' => 'NIM', 'nidn' => 'NIDN', 'nip' => 'NIP',
            'cohort_year' => 'Angkatan', 'academic_status' => 'Status akademik',
            'email' => 'Email', 'whatsapp_number' => 'Nomor WhatsApp',
        ])->validate();

        if ($user->exists && $user->email_verified_at !== null && $this->identityChanged($user, $data)) {
            $field = $student ? 'nim' : ($user->email !== $data['email'] ? 'email' : 'nidn');
            throw ValidationException::withMessages([
                $field => 'Identitas masuk dan email kampus dikunci setelah verifikasi.',
            ]);
        }

        return $data;
    }
}
