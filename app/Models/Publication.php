<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use Carbon\CarbonInterface;
use Database\Factories\PublicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property string $reference_number
 * @property PublicationType $type
 * @property string|null $title
 * @property string|null $abstract
 * @property list<string>|null $keywords
 * @property int|null $publication_year
 * @property int $created_by
 * @property int|null $submitted_for
 * @property PublicationStatus $status
 * @property int $current_step
 * @property CarbonInterface|null $author_consent_confirmed_at
 * @property int|null $author_consent_confirmed_by
 * @property CarbonInterface|null $submitted_at
 * @property CarbonInterface|null $approved_at
 * @property CarbonInterface|null $published_at
 * @property int|null $published_by
 * @property int|null $deleted_by
 * @property CarbonInterface|null $deleted_at
 * @property-read User|null $deletedBy
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read User $creator
 * @property-read User|null $owner
 * @property-read User|null $consentRecorder
 * @property-read User|null $publisher
 * @property-read ArticleDetail|null $articleDetail
 * @property-read Collection<int, PublicationFileVersion> $fileVersions
 * @property-read BookDetail|null $bookDetail
 * @property-read HkiDetail|null $hkiDetail
 */
#[Fillable(['title', 'abstract', 'keywords', 'publication_year'])]
class Publication extends Model
{
    /** @use HasFactory<PublicationFactory> */
    use HasFactory, SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'draft',
        'current_step' => 1,
    ];

    protected static function booted(): void
    {
        static::creating(function (Publication $publication): void {
            $prefix = match ($publication->type) {
                PublicationType::Article => 'art',
                PublicationType::Book => 'buk',
                PublicationType::Hki => 'hki',
            };

            do {
                $referenceNumber = $prefix.random_int(10000000, 99999999);
            } while (static::withTrashed()->where('reference_number', $referenceNumber)->exists());

            $publication->reference_number = $referenceNumber;
        });

        static::saving(function (Publication $publication): void {
            if ($publication->current_step < 1 || $publication->current_step > 5) {
                throw ValidationException::withMessages([
                    'current_step' => 'Langkah pengajuan harus berada pada rentang 1 sampai 5.',
                ]);
            }

            if ($publication->exists && $publication->isDirty('type')) {
                throw ValidationException::withMessages([
                    'type' => 'Jenis publikasi tidak dapat diubah setelah draft dibuat.',
                ]);
            }

            if ($publication->exists && $publication->isDirty('created_by')) {
                throw ValidationException::withMessages([
                    'created_by' => 'Pembuat publikasi tidak dapat diubah.',
                ]);
            }

            if ($publication->exists && $publication->isDirty('reference_number')) {
                throw ValidationException::withMessages([
                    'reference_number' => 'Nomor permohonan tidak dapat diubah.',
                ]);
            }

            if (($publication->published_at === null) !== ($publication->published_by === null)) {
                throw ValidationException::withMessages([
                    'published_at' => 'Waktu publikasi katalog dan aktor penerbitan harus dicatat bersama.',
                ]);
            }

            if ($publication->published_at !== null && $publication->status !== PublicationStatus::Approved) {
                throw ValidationException::withMessages([
                    'published_at' => 'Hanya publikasi yang disetujui dapat ditampilkan pada katalog.',
                ]);
            }
        });
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_for');
    }

    /** @return BelongsTo<User, $this> */
    public function consentRecorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_consent_confirmed_by');
    }

    /** @return BelongsTo<User, $this> */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /** @return BelongsTo<User, $this> */
    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /** @return BelongsToMany<FieldOfStudy, $this> */
    public function fieldsOfStudy(): BelongsToMany
    {
        return $this->belongsToMany(FieldOfStudy::class, 'publication_field_of_study');
    }

    /** @return HasOne<ArticleDetail, $this> */
    public function articleDetail(): HasOne
    {
        return $this->hasOne(ArticleDetail::class);
    }

    /** @return HasOne<BookDetail, $this> */
    public function bookDetail(): HasOne
    {
        return $this->hasOne(BookDetail::class);
    }

    /** @return HasOne<HkiDetail, $this> */
    public function hkiDetail(): HasOne
    {
        return $this->hasOne(HkiDetail::class);
    }

    /** @return HasMany<PublicationAuthor, $this> */
    public function authors(): HasMany
    {
        return $this->hasMany(PublicationAuthor::class)->orderBy('author_order');
    }

    /** @return HasMany<PublicationFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(PublicationFile::class);
    }

    /** @return HasMany<PublicationFileVersion, $this> */
    public function fileVersions(): HasMany
    {
        return $this->hasMany(PublicationFileVersion::class)->orderBy('created_at')->orderBy('id');
    }

    /** @return HasMany<PublicationIdentifierClaim, $this> */
    public function identifierClaims(): HasMany
    {
        return $this->hasMany(PublicationIdentifierClaim::class);
    }

    /** @return HasMany<PublicationStatusLog, $this> */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(PublicationStatusLog::class)->orderBy('created_at')->orderBy('id');
    }

    /** @return HasMany<PublicationActivityLog, $this> */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(PublicationActivityLog::class)->orderBy('created_at')->orderBy('id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => PublicationType::class,
            'status' => PublicationStatus::class,
            'keywords' => 'array',
            'publication_year' => 'integer',
            'current_step' => 'integer',
            'author_consent_confirmed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }
}
