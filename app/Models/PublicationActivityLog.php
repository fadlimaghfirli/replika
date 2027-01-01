<?php

namespace App\Models;

use App\Enums\PublicationActivityEvent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * Internal audit record. Workflow actions must authorize the actor, lock the
 * publication and construct explicit, safe before/after data on the server.
 * Never copy raw request data, storage locations or user credentials here.
 *
 * @property int $id
 * @property int $publication_id
 * @property int $actor_id
 * @property PublicationActivityEvent $event
 * @property string|null $note
 * @property array<string, mixed>|null $changes
 * @property CarbonInterface|null $created_at
 * @property-read Publication $publication
 * @property-read User $actor
 */
#[Hidden(['changes'])]
class PublicationActivityLog extends Model
{
    public const UPDATED_AT = null;

    public const MAX_NOTE_LENGTH = 5000;

    protected static function booted(): void
    {
        static::creating(function (PublicationActivityLog $log): void {
            if ($log->note !== null) {
                $note = preg_replace('/\A[\s\p{Z}]+|[\s\p{Z}]+\z/u', '', $log->note);
                if ($note === null) {
                    throw ValidationException::withMessages(['note' => 'Alasan aktivitas harus berupa teks UTF-8 yang valid.']);
                }

                $log->note = $note === '' ? null : $note;
            }

            if ($log->event === PublicationActivityEvent::Correction && $log->note === null) {
                throw ValidationException::withMessages(['note' => 'Alasan koreksi publikasi wajib diisi.']);
            }

            if ($log->note !== null && mb_strlen($log->note) > self::MAX_NOTE_LENGTH) {
                throw ValidationException::withMessages(['note' => 'Alasan aktivitas maksimal 5.000 karakter.']);
            }

            $changes = $log->getAttribute('changes');
            if ($changes === null) {
                if ($log->event === PublicationActivityEvent::Correction) {
                    throw ValidationException::withMessages(['changes' => 'Riwayat koreksi wajib mencatat perubahan data.']);
                }

                return;
            }

            if (! isset($changes['before'], $changes['after'])
                || ! is_array($changes['before']) || ! is_array($changes['after'])
                || $changes['before'] === $changes['after']) {
                throw ValidationException::withMessages(['changes' => 'Riwayat aktivitas harus berisi data sebelum dan sesudah yang berbeda.']);
            }
        });

        static::updating(function (PublicationActivityLog $log): void {
            throw ValidationException::withMessages(['activity_log' => 'Riwayat aktivitas tidak dapat diubah.']);
        });

        static::deleting(function (PublicationActivityLog $log): void {
            throw ValidationException::withMessages(['activity_log' => 'Riwayat aktivitas tidak dapat dihapus.']);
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
            'event' => PublicationActivityEvent::class,
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
