<?php

namespace App\Models;

use App\Enums\PublicationType;
use Carbon\CarbonInterface;
use Database\Factories\BookDetailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * @property int $publication_id
 * @property int|null $book_type_id
 * @property string|null $isbn
 * @property string|null $eisbn
 * @property string|null $publisher
 * @property string|null $publisher_city
 * @property string|null $edition
 * @property int|null $page_count
 * @property string|null $language
 * @property CarbonInterface|null $publication_date
 * @property string|null $publication_url
 * @property-read Publication $publication
 * @property-read BookType|null $bookType
 */
#[Fillable([
    'book_type_id',
    'isbn',
    'eisbn',
    'publisher',
    'publisher_city',
    'edition',
    'page_count',
    'language',
    'publication_date',
    'publication_url',
])]
class BookDetail extends Model
{
    /** @use HasFactory<BookDetailFactory> */
    use HasFactory;

    protected $table = 'book_details';

    protected $primaryKey = 'publication_id';

    public $incrementing = false;

    public $timestamps = false;

    protected static function booted(): void
    {
        static::saving(function (BookDetail $detail): void {
            if ($detail->exists && $detail->isDirty('publication_id')) {
                throw ValidationException::withMessages([
                    'publication_id' => 'Metadata tidak dapat dipindahkan ke publikasi lain.',
                ]);
            }

            if (! $detail->publication()->where('type', PublicationType::Book->value)->exists()) {
                throw ValidationException::withMessages([
                    'publication_id' => 'Metadata tidak sesuai dengan jenis publikasi.',
                ]);
            }

            if ($detail->book_type_id !== null
                && $detail->isDirty('book_type_id')
                && ! $detail->bookType()->where('is_active', true)->exists()) {
                throw ValidationException::withMessages([
                    'book_type_id' => 'Pilih jenis publikasi yang tersedia dan aktif.',
                ]);
            }
        });
    }

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    /** @return BelongsTo<BookType, $this> */
    public function bookType(): BelongsTo
    {
        return $this->belongsTo(BookType::class, 'book_type_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'page_count' => 'integer',
            'publication_date' => 'date',
        ];
    }
}
