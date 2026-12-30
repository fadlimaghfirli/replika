<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Seed the initial administrator account.
     */
    public function run(): void
    {
        $name = trim((string) config('admin.name'));
        $email = Str::lower(trim((string) config('admin.email')));
        $password = (string) config('admin.password');

        if ($name === '' || $email === '' || $password === '') {
            throw new RuntimeException(
                'ADMIN_NAME, ADMIN_EMAIL, dan ADMIN_PASSWORD wajib dikonfigurasi.'
            );
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException(
                'ADMIN_EMAIL harus menggunakan format email yang valid.'
            );
        }

        if (mb_strlen($password) < 16) {
            throw new RuntimeException(
                'ADMIN_PASSWORD harus memiliki minimal 16 karakter.'
            );
        }

        $existingUser = User::query()
            ->where('email', $email)
            ->first();

        if ($existingUser !== null) {
            if ($existingUser->role !== UserRole::Admin) {
                throw new RuntimeException(
                    'Email Admin sudah digunakan oleh pengguna dengan role berbeda.'
                );
            }

            return;
        }

        if (User::query()->where('role', UserRole::Admin->value)->exists()) {
            throw new RuntimeException('Akun administrator sudah ada. Seeder tidak dapat membuat admin kedua.');
        }

        $admin = new User;

        $admin->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => UserRole::Admin,
            'account_status' => AccountStatus::Active,
            'email_verified_at' => now(),
        ])->save();
    }
}
