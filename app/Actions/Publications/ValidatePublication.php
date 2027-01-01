<?php

namespace App\Actions\Publications;

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Models\Publication;
use App\Models\PublicationStatusLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ValidatePublication
{
    public function __construct(
        private readonly PublicationTransitionRules $rules,
        private readonly ManagePublicationWizard $wizard,
        private readonly ManagePublicationIdentifierClaims $claims,
    ) {}

    /**
     * Administrator transitions only. Submit/resubmit must use SubmitPublication.
     * Approval checks the latest submitted declaration, not a client-supplied flag.
     */
    public function handle(
        User $actor,
        int $publicationId,
        PublicationStatus $expectedStatus,
        int $expectedLogId,
        PublicationStatus $target,
        ?string $note = null,
    ): Publication {
        if (! in_array($target, [PublicationStatus::UnderReview, PublicationStatus::RevisionRequired, PublicationStatus::Approved, PublicationStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'status' => 'Tindakan validasi tersebut tidak diizinkan.',
            ]);
        }

        return DB::transaction(function () use ($actor, $publicationId, $expectedStatus, $expectedLogId, $target, $note): Publication {
            $publication = Publication::query()->lockForUpdate()->findOrFail($publicationId);
            $normalizedNote = $this->rules->assertAllowed($actor, $publication, $expectedStatus, $target, $note);
            $this->rules->assertCurrentLog($publication, $expectedLogId);

            if ($target === PublicationStatus::Approved) {
                $submission = $publication->statusLogs()
                    ->where('to_status', PublicationStatus::Submitted->value)
                    ->reorder('id', 'desc')->first();

                if ($submission === null || $publication->submitted_at === null) {
                    throw ValidationException::withMessages([
                        'status' => 'Riwayat pengiriman pengajuan tidak tersedia.',
                    ]);
                }

                $showsPublication = $publication->type === PublicationType::Article
                    && $submission->article_manuscript_shows_publication === true;

                $this->wizard->assertReady($publication, $showsPublication);
            }

            $from = $publication->status;
            $transitionAt = now();
            $publication->status = $target;
            if ($target === PublicationStatus::Approved) {
                $publication->approved_at = $transitionAt;
            }
            if (! $publication->save()) {
                throw new RuntimeException('Perubahan status publikasi gagal disimpan.');
            }

            // Recheck canonical claims on approval. Unchanged claims keep their IDs.
            // Rejection releases them; review and revision leave them untouched.
            if ($target === PublicationStatus::Approved) {
                $this->claims->synchronize($publication);
            } elseif ($target === PublicationStatus::Rejected) {
                $this->claims->releaseRejected($publication);
            }

            $log = new PublicationStatusLog;
            $log->actor_id = $actor->id;
            $log->from_status = $from;
            $log->to_status = $target;
            $log->note = $normalizedNote;
            $log->created_at = $transitionAt;
            if ($publication->statusLogs()->save($log) === false) {
                throw new RuntimeException('Riwayat validasi gagal disimpan.');
            }

            return $publication->refresh();
        }, 3);
    }
}
