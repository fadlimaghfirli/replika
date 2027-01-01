<?php

namespace App\Models;

use App\Enums\PublicationFileCategory;
use Carbon\CarbonInterface;
use Database\Factories\PublicationFileFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property int $publication_id
 * @property int $uploaded_by
 * @property PublicationFileCategory $category
 * @property string $original_name
 * @property string $path
 * @property string $disk
 * @property string $mime_type
 * @property int $size
 * @property string $checksum
 * @property bool $is_public
 * @property int $current_version
 * @property int|null $current_version_uploaded_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Publication $publication
 * @property-read User $uploader
 * @property-read User|null $currentVersionUploader
 */
#[Hidden(['disk', 'path', 'checksum'])]
class PublicationFile extends Model
{
    /** @use HasFactory<PublicationFileFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_public' => false,
    ];

    protected static function booted(): void
    {
        static::saving(function (PublicationFile $file): void {
            if ($file->exists && ($file->isDirty('publication_id') || $file->isDirty('uploaded_by'))) {
                throw ValidationException::withMessages([
                    'publication_id' => 'Publikasi dan pengunggah awal berkas tidak dapat diubah.',
                ]);
            }

            if ($file->exists && $file->isDirty('current_version_uploaded_by')
                && (! $file->isDirty('current_version')
                    || (int) $file->current_version !== (int) $file->getRawOriginal('current_version') + 1)) {
                throw ValidationException::withMessages([
                    'current_version_uploaded_by' => 'Pengunggah versi aktif hanya dapat berubah bersama kenaikan nomor versi.',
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
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** @return BelongsTo<User, $this> */
    public function currentVersionUploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_version_uploaded_by');
    }

    /** @return HasMany<PublicationFileVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(PublicationFileVersion::class)->orderByDesc('version');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'category' => PublicationFileCategory::class,
            'size' => 'integer',
            'is_public' => 'boolean',
            'current_version' => 'integer',
        ];
    }
}
