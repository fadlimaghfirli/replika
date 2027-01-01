<?php

namespace App\Models;

use App\Enums\UserRole;
use Carbon\CarbonInterface;
use Database\Factories\PublicationAuthorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property int $publication_id
 * @property int|null $user_id
 * @property string $name
 * @property string|null $affiliation
 * @property int $author_order
 * @property bool $is_corresponding
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Publication $publication
 * @property-read User|null $user
 */
#[Fillable(['name', 'affiliation', 'author_order', 'is_corresponding'])]
class PublicationAuthor extends Model
{
    /** @use HasFactory<PublicationAuthorFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_corresponding' => false,
    ];

    protected static function booted(): void
    {
        static::saving(function (PublicationAuthor $author): void {
            if ($author->exists && $author->isDirty('publication_id')) {
                throw ValidationException::withMessages([
                    'publication_id' => 'Penulis tidak dapat dipindahkan ke publikasi lain.',
                ]);
            }

            if ($author->author_order < 1 || $author->author_order > 65535) {
                throw ValidationException::withMessages([
                    'author_order' => 'Urutan penulis harus berada pada rentang 1 sampai 65535.',
                ]);
            }

            if ($author->user_id !== null && (! $author->exists || $author->isDirty('user_id'))
                && ! $author->user()->whereIn('role', [UserRole::Mahasiswa->value, UserRole::Dosen->value])->exists()) {
                throw ValidationException::withMessages([
                    'user_id' => 'Penulis internal harus merupakan akun mahasiswa atau dosen.',
                ]);
            }
        });
    }

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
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
            'author_order' => 'integer',
            'is_corresponding' => 'boolean',
        ];
    }
}
