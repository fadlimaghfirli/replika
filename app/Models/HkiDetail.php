<?php

namespace App\Models;

use App\Enums\PublicationType;
use Carbon\CarbonInterface;
use Database\Factories\HkiDetailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * @property int $publication_id
 * @property int|null $intellectual_property_type_id
 * @property string|null $application_number
 * @property string|null $registration_number
 * @property CarbonInterface|null $application_date
 * @property CarbonInterface|null $registration_date
 * @property string|null $rights_holder
 * @property string|null $registration_authority
 * @property string|null $reference_url
 * @property-read Publication $publication
 * @property-read IntellectualPropertyType|null $intellectualPropertyType
 */
#[Fillable([
    'intellectual_property_type_id',
    'application_number',
    'registration_number',
    'application_date',
    'registration_date',
    'rights_holder',
    'registration_authority',
    'reference_url',
])]
class HkiDetail extends Model
{
    /** @use HasFactory<HkiDetailFactory> */
    use HasFactory;

    protected $table = 'hki_details';

    protected $primaryKey = 'publication_id';

    public $incrementing = false;

    public $timestamps = false;

    protected static function booted(): void
    {
        static::saving(function (HkiDetail $detail): void {
            if ($detail->exists && $detail->isDirty('publication_id')) {
                throw ValidationException::withMessages([
                    'publication_id' => 'Metadata tidak dapat dipindahkan ke publikasi lain.',
                ]);
            }

            if (! $detail->publication()->where('type', PublicationType::Hki->value)->exists()) {
                throw ValidationException::withMessages([
                    'publication_id' => 'Metadata tidak sesuai dengan jenis publikasi.',
                ]);
            }

            if ($detail->intellectual_property_type_id !== null
                && $detail->isDirty('intellectual_property_type_id')
                && ! $detail->intellectualPropertyType()->where('is_active', true)->exists()) {
                throw ValidationException::withMessages([
                    'intellectual_property_type_id' => 'Pilih jenis publikasi yang tersedia dan aktif.',
                ]);
            }
        });
    }

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    /** @return BelongsTo<IntellectualPropertyType, $this> */
    public function intellectualPropertyType(): BelongsTo
    {
        return $this->belongsTo(IntellectualPropertyType::class, 'intellectual_property_type_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'application_date' => 'date',
            'registration_date' => 'date',
        ];
    }
}
