<?php

namespace App\Actions\Publications;

use App\Enums\PublicationActivityEvent;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Models\Publication;
use App\Models\PublicationActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** The only authorized orchestration entry point for approved data corrections. */
class CorrectApprovedPublication
{
    public function __construct(
        private readonly ManagePublicationDraft $drafts,
        private readonly ManagePublicationMetadata $metadata,
        private readonly ManagePublicationAuthors $authors,
        private readonly ManagePublicationConsent $consent,
        private readonly ManagePublicationWizard $wizard,
        private readonly ManagePublicationIdentifierClaims $claims,
        private readonly PublicationTransitionRules $rules,
        private readonly PublicationCorrectionSnapshot $snapshots,
    ) {}

    /**
     * Each supplied section uses the complete existing wizard payload. Omitted
     * sections are unchanged. The actor must confirm renewed consent explicitly
     * for any real correction involving multiple authors. Files are not editable
     * here; the original submitted manuscript declaration stays historical.
     *
     * @param  array<string, mixed>  $input
     */
    public function handle(
        User $actor,
        int $publicationId,
        int $expectedLogId,
        ?int $expectedActivityLogId,
        array $input,
        string $note,
        bool $authorConsentConfirmed = false,
    ): Publication {
        return DB::transaction(function () use ($actor, $publicationId, $expectedLogId, $expectedActivityLogId, $input, $note, $authorConsentConfirmed): Publication {
            $publication = Publication::query()->lockForUpdate()->findOrFail($publicationId);
            $actor = User::query()->findOrFail($actor->id);
            Gate::forUser($actor)->authorize('correctApproved', $publication);
            $this->rules->assertCurrentLog($publication, $expectedLogId);
            $latestActivity = $publication->activityLogs()->reorder('id', 'desc')->first();
            if ($latestActivity?->id !== $expectedActivityLogId) {
                throw ValidationException::withMessages(['activity_log' => 'Riwayat aktivitas telah berubah. Muat ulang halaman sebelum melakukan koreksi.']);
            }
            $note = $this->normalizeNote($note);
            $sections = $this->validateSections($input);
            $submission = $publication->statusLogs()->where('to_status', PublicationStatus::Submitted->value)->reorder('id', 'desc')->first();
            if ($submission === null || $publication->submitted_at === null || $publication->approved_at === null) {
                throw ValidationException::withMessages(['status' => 'Riwayat pengajuan dan persetujuan tidak lengkap.']);
            }
            $showsPublication = $publication->type === PublicationType::Article && $submission->article_manuscript_shows_publication === true;
            $before = $this->snapshots->capture($publication);
            $beforeConsent = $this->snapshots->consent($publication);
            $beforeCatalog = $this->snapshots->catalog($publication);

            if (isset($sections['information'])) {
                $publication = $this->drafts->applyApprovedCorrection($actor, $publication, $sections['information']);
            }
            if (isset($sections['metadata'])) {
                $publication = $this->metadata->applyApprovedCorrection($actor, $publication, $sections['metadata']);
            }
            $informationOwner = $publication->submitted_for;
            if (isset($sections['authorship'])) {
                $publication = $this->authors->applyApprovedCorrection($actor, $publication, $sections['authorship']);
                if (isset($sections['information']) && $publication->submitted_for !== $informationOwner) {
                    throw ValidationException::withMessages(['submitted_for' => 'Pemilik pada informasi umum dan kepenulisan harus sama.']);
                }
            }

            $publication->refresh();
            $after = $this->snapshots->capture($publication);
            $diffBefore = [];
            $diffAfter = [];
            foreach ($before as $key => $value) {
                if ($value !== $after[$key]) {
                    $diffBefore[$key] = $value;
                    $diffAfter[$key] = $after[$key];
                }
            }
            if ($diffBefore === []) {
                throw ValidationException::withMessages(['correction' => 'Tidak ada perubahan data publikasi untuk dikoreksi.']);
            }

            $this->authors->assertComplete($publication);
            if ($this->consent->isRequired($publication)) {
                if (! $authorConsentConfirmed) {
                    throw ValidationException::withMessages(['author_consent' => 'Konfirmasikan kembali persetujuan seluruh penulis atas data yang dikoreksi.']);
                }
                $publication->author_consent_confirmed_at = now();
                $publication->author_consent_confirmed_by = $actor->id;
            } else {
                $publication->author_consent_confirmed_at = null;
                $publication->author_consent_confirmed_by = null;
            }

            // Conservative policy: every real correction requires an explicit
            // subsequent publication to the catalog, even a spelling change.
            $wasPublished = $publication->published_at !== null;
            $publication->published_at = null;
            $publication->published_by = null;
            if (! $publication->save()) {
                throw new RuntimeException('Koreksi publikasi gagal disimpan.');
            }
            $this->wizard->assertReady($publication, $showsPublication);
            $this->claims->synchronize($publication);
            $afterConsent = $this->snapshots->consent($publication);
            if ($beforeConsent !== $afterConsent) {
                $diffBefore['consent'] = $beforeConsent;
                $diffAfter['consent'] = $afterConsent;
            }
            $this->append($publication, $actor, PublicationActivityEvent::Correction, $note, $diffBefore, $diffAfter);
            if ($wasPublished) {
                $this->append($publication, $actor, PublicationActivityEvent::CatalogUnpublished, $note, $beforeCatalog, $this->snapshots->catalog($publication));
            }

            return $publication->refresh();
        }, 3);
    }

    private function normalizeNote(string $note): string
    {
        $normalized = preg_replace('/\A[\s\p{Z}]+|[\s\p{Z}]+\z/u', '', $note);
        if ($normalized === null || $normalized === '' || mb_strlen($normalized) > PublicationActivityLog::MAX_NOTE_LENGTH) {
            throw ValidationException::withMessages(['note' => 'Alasan koreksi wajib diisi, berupa teks valid, maksimal 5.000 karakter.']);
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{information?: array<string, mixed>, metadata?: array<string, mixed>, authorship?: array<string, mixed>}
     */
    private function validateSections(array $input): array
    {
        /** @var array{sections: array{information?: array<string, mixed>, metadata?: array<string, mixed>, authorship?: array<string, mixed>}} $validated */
        $validated = Validator::make(['sections' => $input], [
            'sections' => ['required', 'array:information,metadata,authorship', 'min:1'],
            'sections.information' => ['sometimes', 'required', 'array:title,abstract,keywords,publication_year,submitted_for,field_of_study_ids'],
            'sections.metadata' => ['sometimes', 'required', 'array'],
            'sections.authorship' => ['sometimes', 'required', 'array:submitted_for,authors'],
        ])->validate();

        return $validated['sections'];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function append(Publication $publication, User $actor, PublicationActivityEvent $event, string $note, array $before, array $after): void
    {
        $log = new PublicationActivityLog;
        $log->actor_id = $actor->id;
        $log->event = $event;
        $log->note = $note;
        $log->setAttribute('changes', ['before' => $before, 'after' => $after]);
        if ($publication->activityLogs()->save($log) === false) {
            throw new RuntimeException('Riwayat aktivitas gagal disimpan.');
        }
    }
}
