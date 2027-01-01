<?php

namespace App\Actions\Publications;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManagePublicationWizard
{
    public function __construct(
        private readonly ManagePublicationDraft $drafts,
        private readonly ManagePublicationMetadata $metadata,
        private readonly ManagePublicationAuthors $authors,
        private readonly AssertPublicationFilesComplete $files,
        private readonly ManagePublicationConsent $consent,
    ) {}

    /**
     * Save step three; roll back authorship if advancing fails. No filesystem
     * mutations are performed in this outer transaction.
     *
     * @param  array<string, mixed>  $input
     */
    public function saveAuthors(User $actor, int $publicationId, array $input, bool $advance = false): Publication
    {
        return DB::transaction(function () use ($actor, $publicationId, $input, $advance): Publication {
            $publication = $this->authors->save($actor, $publicationId, $input);

            if ($advance) {
                $this->assertThrough($publication, 3, false);
                $publication->current_step = max(4, $publication->current_step);
                $publication->save();
            }

            return $publication;
        }, 3);
    }

    /**
     * Files are saved individually by the existing upload/replace/delete actions.
     * This method only validates persisted data and advances the progress marker.
     */
    public function advanceFromFiles(User $actor, int $publicationId, bool $articleManuscriptShowsPublication = false): Publication
    {
        return DB::transaction(function () use ($actor, $publicationId, $articleManuscriptShowsPublication): Publication {
            $publication = $this->editable($actor, $publicationId);
            $this->assertThrough($publication, 4, $articleManuscriptShowsPublication);
            $publication->current_step = 5;
            $publication->save();

            return $publication;
        }, 3);
    }

    /** Save step five as draft, without submitting or modifying status history. */
    public function saveReview(User $actor, int $publicationId, bool $confirmed): Publication
    {
        return $this->consent->save($actor, $publicationId, $confirmed);
    }

    /**
     * A read-only completeness snapshot. The keys in steps are step numbers;
     * an empty error map means that step passed its current checks.
     *
     * @return array{current_step: int, ready: bool, steps: array<int, array<string, array<int, string>>>, consent_required: bool, consent_confirmed: bool}
     */
    public function review(User $actor, int $publicationId, bool $articleManuscriptShowsPublication = false): array
    {
        return DB::transaction(function () use ($actor, $publicationId, $articleManuscriptShowsPublication): array {
            $publication = $this->editable($actor, $publicationId);
            $steps = $this->collectErrors($publication, 5, $articleManuscriptShowsPublication);

            return [
                'current_step' => $publication->current_step,
                'ready' => array_filter($steps) === [],
                'steps' => $steps,
                'consent_required' => $this->consent->isRequired($publication),
                'consent_confirmed' => $this->consent->hasConfirmation($publication),
            ];
        }, 3);
    }

    /**
     * Reusable submission prerequisite, not a status transition or authorization.
     * The workflow MUST authorize the actor and call this with a freshly locked
     * parent inside its own transaction, before claiming identifiers or submitting.
     */
    public function assertReady(Publication $publication, bool $articleManuscriptShowsPublication = false): void
    {
        $this->assertThrough($publication, 5, $articleManuscriptShowsPublication);
    }

    private function editable(User $actor, int $publicationId): Publication
    {
        $publication = Publication::query()->lockForUpdate()->findOrFail($publicationId);
        $actor = User::query()->findOrFail($actor->id);
        $this->authors->authorizeEditable($actor, $publication);

        return $publication;
    }

    private function assertThrough(Publication $publication, int $lastStep, bool $articleManuscriptShowsPublication): void
    {
        $errors = [];
        foreach ($this->collectErrors($publication, $lastStep, $articleManuscriptShowsPublication) as $stepErrors) {
            foreach ($stepErrors as $key => $messages) {
                $errors[$key] = array_merge($errors[$key] ?? [], $messages);
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** @return array<int, array<string, array<int, string>>> */
    private function collectErrors(Publication $publication, int $lastStep, bool $articleManuscriptShowsPublication): array
    {
        $steps = [];
        for ($step = 1; $step <= $lastStep; $step++) {
            try {
                switch ($step) {
                    case 1:
                        $this->drafts->assertInformationComplete($publication);
                        break;
                    case 2:
                        $this->metadata->assertMetadataComplete($publication);
                        break;
                    case 3:
                        $this->authors->assertComplete($publication);
                        break;
                    case 4:
                        $this->files->handle($publication, $articleManuscriptShowsPublication);
                        break;
                    case 5:
                        $this->consent->assertConfirmed($publication);
                        break;
                }
                $steps[$step] = [];
            } catch (ValidationException $exception) {
                $steps[$step] = $exception->errors();
            }
        }

        return $steps;
    }
}
