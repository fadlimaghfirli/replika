<?php

namespace App\Models;

use App\Enums\PublicationFileCategory;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * Immutable snapshot of a file version superseded by an approved correction.
 *
 * @property int $id
 * @property int $publication_id
 * @property int $publication_file_id
 * @property int $version
 * @property PublicationFileCategory $category
 * @property int $uploaded_by
 * @property int $replaced_by
 * @property string $original_name
 * @property string $path
 * @property string $disk
 * @property string $mime_type
 * @property int $size
 * @property string $checksum
 * @property string $reason
 * @property CarbonInterface|null $created_at
 * @property-read Publication $publication
 * @property-read PublicationFile $file
 * @property-read User $uploader
 * @property-read User $replacer
 */
#[Hidden(['disk', 'path', 'checksum'])]
class PublicationFileVersion extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::creating(function (PublicationFileVersion $version): void {
            if ($version->version < 1) {
                throw ValidationException::withMessages(['version' => 'Nomor versi dokumen tidak valid.']);
            }

            $reason = preg_replace('/\A[\s\p{Z}]+|[\s\p{Z}]+\z/u', '', $version->reason);
            if ($reason === null || $reason === '' || mb_strlen($reason) > 5000) {
                throw ValidationException::withMessages(['reason' => 'Alasan penggantian dokumen wajib diisi dan maksimal 5.000 karakter.']);
            }

            $version->reason = $reason;
        });

        static::updating(function (PublicationFileVersion $version): void {
            throw ValidationException::withMessages(['file_version' => 'Arsip versi dokumen tidak dapat diubah.']);
        });

        static::deleting(function (PublicationFileVersion $version): void {
            throw ValidationException::withMessages(['file_version' => 'Arsip versi dokumen tidak dapat dihapus.']);
        });
    }

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    /** @return BelongsTo<PublicationFile, $this> */
    public function file(): BelongsTo
    {
        return $this->belongsTo(PublicationFile::class, 'publication_file_id');
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** @return BelongsTo<User, $this> */
    public function replacer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replaced_by');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'category' => PublicationFileCategory::class,
            'version' => 'integer',
            'size' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
