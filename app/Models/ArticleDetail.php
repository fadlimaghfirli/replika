<?php

namespace App\Models;

use App\Enums\PublicationType;
use Carbon\CarbonInterface;
use Database\Factories\ArticleDetailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Validation\ValidationException;

/**
 * @property int $publication_id
 * @property int|null $article_type_id
 * @property string|null $journal_name
 * @property string|null $publisher
 * @property string|null $issn
 * @property string|null $eissn
 * @property string|null $volume
 * @property string|null $issue
 * @property string|null $pages
 * @property string|null $doi
 * @property CarbonInterface|null $publication_date
 * @property string|null $indexing
 * @property int|null $sinta_rank
 * @property string|null $publication_url
 * @property-read Publication $publication
 * @property-read ArticleType|null $articleType
 */
#[Fillable([
    'article_type_id',
    'journal_name',
    'publisher',
    'issn',
    'eissn',
    'volume',
    'issue',
    'pages',
    'doi',
    'publication_date',
    'sinta_rank',
    'publication_url',
])]
class ArticleDetail extends Model
{
    /** @use HasFactory<ArticleDetailFactory> */
    use HasFactory;

    protected $table = 'article_details';

    protected $primaryKey = 'publication_id';

    public $incrementing = false;

    public $timestamps = false;

    protected static function booted(): void
    {
        static::saving(function (ArticleDetail $detail): void {
            if ($detail->sinta_rank !== null && ($detail->sinta_rank < 0 || $detail->sinta_rank > 6)) {
                throw ValidationException::withMessages(['sinta_rank' => 'Peringkat akreditasi tidak valid.']);
            }

            if ($detail->exists && $detail->isDirty('publication_id')) {
                throw ValidationException::withMessages([
                    'publication_id' => 'Metadata tidak dapat dipindahkan ke publikasi lain.',
                ]);
            }

            if (! $detail->publication()->where('type', PublicationType::Article->value)->exists()) {
                throw ValidationException::withMessages([
                    'publication_id' => 'Metadata tidak sesuai dengan jenis publikasi.',
                ]);
            }

            if ($detail->article_type_id !== null
                && $detail->isDirty('article_type_id')
                && ! $detail->articleType()->where('is_active', true)->exists()) {
                throw ValidationException::withMessages([
                    'article_type_id' => 'Pilih jenis publikasi yang tersedia dan aktif.',
                ]);
            }
        });
    }

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    /** @return BelongsTo<ArticleType, $this> */
    public function articleType(): BelongsTo
    {
        return $this->belongsTo(ArticleType::class, 'article_type_id');
    }

    /** @return BelongsToMany<Indexing, $this> */
    public function indexings(): BelongsToMany
    {
        return $this->belongsToMany(Indexing::class, 'article_detail_indexing', 'publication_id', 'indexing_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'publication_date' => 'date',
            'sinta_rank' => 'integer',
        ];
    }
}
