<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property UserRole $role
 * @property AccountStatus $account_status
 * @property string|null $whatsapp_number
 * @property string|null $profile_photo_path
 * @property string|null $recovery_email
 * @property CarbonInterface|null $recovery_email_verified_at
 * @property-read StudentProfile|null $studentProfile
 * @property-read LecturerProfile|null $lecturerProfile
 * @property CarbonInterface|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden([
    'password',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'remember_token',
    'admin_slot',
    'recovery_email',
    'recovery_email_verified_at',
    'whatsapp_number',
    'profile_photo_path',
])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'account_status' => 'menunggu_aktivasi',
    ];

    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            if ($user->getRawOriginal('role') === UserRole::Admin->value
                && ($user->role !== UserRole::Admin || $user->account_status !== AccountStatus::Active)) {
                throw ValidationException::withMessages([
                    'account_status' => 'Akun administrator harus tetap aktif sebagai admin.',
                ]);
            }

            if ($user->isDirty('role') && ($user->studentProfile()->exists() || $user->lecturerProfile()->exists())) {
                throw ValidationException::withMessages([
                    'role' => 'Peran tidak dapat diubah selama akun memiliki profil akademik.',
                ]);
            }

            if ($user->isDirty('recovery_email')) {
                $user->recovery_email_verified_at = null;
            }
        });

        static::deleting(function (User $user): void {
            if ($user->getRawOriginal('role') === UserRole::Admin->value) {
                throw ValidationException::withMessages([
                    'user' => 'Akun administrator tidak dapat dihapus.',
                ]);
            }
        });
    }

    /** @return HasOne<StudentProfile, $this> */
    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    /** @return HasOne<LecturerProfile, $this> */
    public function lecturerProfile(): HasOne
    {
        return $this->hasOne(LecturerProfile::class);
    }

    /** @return HasMany<Publication, $this> */
    public function createdPublications(): HasMany
    {
        return $this->hasMany(Publication::class, 'created_by');
    }

    /** @return HasMany<Publication, $this> */
    public function ownedPublications(): HasMany
    {
        return $this->hasMany(Publication::class, 'submitted_for');
    }

    /** @return HasMany<PublicationAuthor, $this> */
    public function publicationAuthorships(): HasMany
    {
        return $this->hasMany(PublicationAuthor::class);
    }

    /** @return HasMany<PublicationFile, $this> */
    public function uploadedPublicationFiles(): HasMany
    {
        return $this->hasMany(PublicationFile::class, 'uploaded_by');
    }

    /** @return HasMany<PublicationStatusLog, $this> */
    public function publicationStatusLogs(): HasMany
    {
        return $this->hasMany(PublicationStatusLog::class, 'actor_id');
    }

    /** @return HasMany<PublicationActivityLog, $this> */
    public function publicationActivityLogs(): HasMany
    {
        return $this->hasMany(PublicationActivityLog::class, 'actor_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'role' => UserRole::class,
            'account_status' => AccountStatus::class,
            'recovery_email_verified_at' => 'datetime',
        ];
    }
}
