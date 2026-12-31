<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AccountLinks
{
    public const ACTIVATION = 'activation';

    public const RECOVERY = 'recovery';

    // Panggil saat baris pengguna sudah dikunci dalam transaksi.
    public function issue(User $user, string $purpose, string $address): string
    {
        $route = match ($purpose) {
            self::ACTIVATION => 'activation.show',
            self::RECOVERY => 'recovery.verify',
            default => throw new InvalidArgumentException('Tujuan tautan akun tidak dikenali.'),
        };

        $id = (string) Str::uuid();
        $expires = now()->addHours(24);

        DB::table('account_email_links')->updateOrInsert(
            ['user_id' => $user->id, 'purpose' => $purpose],
            ['id' => $id, 'address' => $address, 'expires_at' => $expires]
        );

        $path = URL::temporarySignedRoute($route, $expires, ['link' => $id], absolute: false);

        return rtrim((string) config('app.url'), '/').$path;
    }

    public function resolve(string $id, string $purpose, bool $lock = false): ?User
    {
        $query = DB::table('account_email_links')
            ->where('id', $id)
            ->where('purpose', $purpose)
            ->where('expires_at', '>', now());

        $owner = (clone $query)->value('user_id');

        if ($owner === null) {
            return null;
        }

        $users = User::query()->whereKey($owner);

        // Urutan kunci sama dengan penerbitan ulang. Periksa ulang ID setelah mengunci pengguna.
        if ($lock) {
            $users->lockForUpdate();
            $query->lockForUpdate();
        }

        $user = $users->first();
        $record = $query->first();

        if ($user === null || $record === null) {
            return null;
        }

        $address = match ($purpose) {
            self::ACTIVATION => $user->email,
            self::RECOVERY => $user->recovery_email,
            default => null,
        };

        return $address !== null && $address === $record->address ? $user : null;
    }

    public function consume(string $id): void
    {
        abort_unless(DB::table('account_email_links')->where('id', $id)->delete() === 1, 410);
    }
}
