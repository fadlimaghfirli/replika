<?php

namespace App\Actions\Publications;

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Models\Publication;
use App\Models\PublicationStatusLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitPublication
{
    public function __construct(
        private readonly PublicationTransitionRules $rules,
        private readonly ManagePublicationWizard $wizard,
        private readonly ManagePublicationIdentifierClaims $claims,
    ) {}

    /**
     * First submission or resubmission. The actor must come from authentication;
     * the expected status and latest status log ID come from the viewed record.
     * Consent is checked from persisted data, never implicitly granted here.
     */
    public function handle(
        User $actor,
        int $publicationId,
        PublicationStatus $expectedStatus,
        int $expectedLogId,
        bool $articleManuscriptShowsPublication = false,
        ?string $note = null,
    ): Publication {
        return DB::transaction(function () use ($actor, $publicationId, $expectedStatus, $expectedLogId, $articleManuscriptShowsPublication, $note): Publication {
            $publication = Publication::query()->lockForUpdate()->findOrFail($publicationId);
            $normalizedNote = $this->rules->assertAllowed($actor, $publication, $expectedStatus, PublicationStatus::Submitted, $note);
            $this->rules->assertCurrentLog($publication, $expectedLogId);

            if ($articleManuscriptShowsPublication && $publication->type !== PublicationType::Article) {
                throw ValidationException::withMessages([
                    'article_manuscript_shows_publication' => 'Deklarasi bukti terbit naskah utama hanya berlaku untuk artikel.',
                ]);
            }

            $this->wizard->assertReady($publication, $articleManuscriptShowsPublication);

            $from = $publication->status;
            $submittedAt = now();
            $publication->status = PublicationStatus::Submitted;
            $publication->submitted_at = $submittedAt;
            $publication->current_step = 5;
            $publication->save();

            // The claims action requires Submitted and the same outer transaction.
            // Any conflict rolls back both status and timestamp, as well as claims.
            $this->claims->synchronize($publication);

            $log = new PublicationStatusLog;
            $log->actor_id = $actor->id;
            $log->from_status = $from;
            $log->to_status = PublicationStatus::Submitted;
            $log->note = $normalizedNote;
            $log->created_at = $submittedAt;
            $log->article_manuscript_shows_publication = $publication->type === PublicationType::Article
                ? $articleManuscriptShowsPublication
                : null;
            $publication->statusLogs()->save($log);

            return $publication->refresh();
        }, 3);
    }
}
