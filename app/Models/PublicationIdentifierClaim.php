<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $publication_id
 * @property string $identifier_type
 * @property string $normalized_value
 * @property string $identifier_hash
 * @property CarbonInterface $created_at
 * @property-read Publication $publication
 */
class PublicationIdentifierClaim extends Model
{
    public $timestamps = false;

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
