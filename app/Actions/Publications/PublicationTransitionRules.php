<?php

namespace App\Actions\Publications;

use App\Enums\PublicationStatus;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Read-only workflow guard. The eventual transition action must call this with
 * a freshly locked publication inside the same transaction as all other checks,
 * identifier claims, timestamp updates and the append-only status log.
 */
class PublicationTransitionRules
{
    public const MAX_NOTE_LENGTH = 5000;

    /** Return the normalized note; never write or submit a publication. */
    public function assertAllowed(
        User $actor,
        Publication $publication,
        PublicationStatus $expectedStatus,
        PublicationStatus $target,
        ?string $note = null,
    ): ?string {
        $actor = User::query()->findOrFail($actor->id);
        Gate::forUser($actor)->authorize(
            $target === PublicationStatus::Submitted ? 'submit' : 'validateSubmission',
            $publication,
        );

        if ($publication->status !== $expectedStatus) {
            throw ValidationException::withMessages([
                'status' => 'Status pengajuan telah berubah. Muat ulang halaman sebelum melanjutkan.',
            ]);
        }

        if (! $publication->status->canTransitionTo($target)) {
            throw ValidationException::withMessages([
                'status' => 'Perubahan status pengajuan tersebut tidak diizinkan.',
            ]);
        }

        return $this->normalizeNote($target, $note);
    }

    /** Check the workflow generation while the parent row is locked. */
    public function assertCurrentLog(Publication $publication, int $expectedLogId): void
    {
        $latest = $publication->statusLogs()->reorder('id', 'desc')->first();

        if ($latest === null || $latest->id !== $expectedLogId || $latest->to_status !== $publication->status) {
            throw ValidationException::withMessages([
                'status' => 'Riwayat status pengajuan telah berubah atau tidak sesuai. Muat ulang halaman sebelum melanjutkan.',
            ]);
        }
    }

    private function normalizeNote(PublicationStatus $target, ?string $note): ?string
    {
        if ($note !== null) {
            $note = preg_replace('/\A[\s\p{Z}]+|[\s\p{Z}]+\z/u', '', $note);

            if ($note === null) {
                throw ValidationException::withMessages(['note' => 'Catatan harus berupa teks UTF-8 yang valid.']);
            }

            if ($note === '') {
                $note = null;
            }
        }

        if ($target->requiresTransitionNote() && $note === null) {
            throw ValidationException::withMessages(['note' => 'Catatan wajib diisi untuk permintaan revisi atau penolakan.']);
        }

        if ($note !== null && mb_strlen($note) > self::MAX_NOTE_LENGTH) {
            throw ValidationException::withMessages(['note' => 'Catatan maksimal 5.000 karakter.']);
        }

        return $note;
    }
}
