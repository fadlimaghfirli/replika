<?php

namespace App\Models;

use App\Enums\AcademicStatus;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property int $user_id
 * @property string $nim
 * @property int $cohort_year
 * @property AcademicStatus $academic_status
 * @property-read User $user
 */
#[Fillable(['nim', 'cohort_year', 'academic_status'])]
class StudentProfile extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'academic_status' => 'aktif',
    ];

    protected static function booted(): void
    {
        static::saving(function (StudentProfile $profile): void {
            if (! $profile->user()->where('role', UserRole::Mahasiswa->value)->exists()) {
                throw ValidationException::withMessages([
                    'user_id' => 'Profil mahasiswa memerlukan akun mahasiswa.',
                ]);
            }

            if ($profile->isDirty('nim') && LecturerProfile::query()->where('nidn', $profile->nim)->exists()) {
                throw ValidationException::withMessages([
                    'nim' => 'NIM sudah digunakan sebagai NIDN.',
                ]);
            }
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'cohort_year' => 'integer',
            'academic_status' => AcademicStatus::class,
        ];
    }
}
