<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use Carbon\CarbonInterface;
use Database\Factories\PublicationStatusLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property int $publication_id
 * @property int $actor_id
 * @property PublicationStatus|null $from_status
 * @property PublicationStatus $to_status
 * @property string|null $note
 * @property bool|null $article_manuscript_shows_publication
 * @property CarbonInterface|null $created_at
 * @property-read Publication $publication
 * @property-read User $actor
 */
class PublicationStatusLog extends Model
{
    /** @use HasFactory<PublicationStatusLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::creating(function (PublicationStatusLog $log): void {
            if ($log->from_status === null && $log->to_status !== PublicationStatus::Draft) {
                throw ValidationException::withMessages([
                    'from_status' => 'Status asal hanya boleh kosong pada pencatatan draft awal.',
                ]);
            }
        });

        static::updating(function (PublicationStatusLog $log): void {
            throw ValidationException::withMessages([
                'status_log' => 'Riwayat status tidak dapat diubah.',
            ]);
        });

        static::deleting(function (PublicationStatusLog $log): void {
            throw ValidationException::withMessages([
                'status_log' => 'Riwayat status tidak dapat dihapus.',
            ]);
        });
    }

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'from_status' => PublicationStatus::class,
            'to_status' => PublicationStatus::class,
            'article_manuscript_shows_publication' => 'boolean',
            'created_at' => 'datetime',
        ];
    }
}
