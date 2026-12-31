<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property int $user_id
 * @property string $nidn
 * @property string|null $nip
 * @property-read User $user
 */
#[Fillable(['nidn', 'nip'])]
class LecturerProfile extends Model
{
    protected static function booted(): void
    {
        static::saving(function (LecturerProfile $profile): void {
            if (! $profile->user()->where('role', UserRole::Dosen->value)->exists()) {
                throw ValidationException::withMessages([
                    'user_id' => 'Profil dosen memerlukan akun dosen.',
                ]);
            }

            if ($profile->isDirty('nidn') && StudentProfile::query()->where('nim', $profile->nidn)->exists()) {
                throw ValidationException::withMessages([
                    'nidn' => 'NIDN sudah digunakan sebagai NIM.',
                ]);
            }
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
