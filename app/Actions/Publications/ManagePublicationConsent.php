<?php

namespace App\Actions\Publications;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManagePublicationConsent
{
    public function __construct(private readonly ManagePublicationAuthors $authors) {}

    /**
     * Record or withdraw the actor's declaration of consent obtained outside REPLIKA.
     * The caller supplies the authenticated actor, not an actor ID from the request.
     */
    public function save(User $actor, int $publicationId, bool $confirmed): Publication
    {
        return DB::transaction(function () use ($actor, $publicationId, $confirmed): Publication {
            $publication = Publication::query()->lockForUpdate()->findOrFail($publicationId);
            $actor = User::query()->findOrFail($actor->id);

            $this->authors->authorizeEditable($actor, $publication);

            if ($confirmed) {
                $this->authors->assertComplete($publication);

                if (! $this->isRequired($publication)) {
                    throw ValidationException::withMessages([
                        'author_consent' => 'Konfirmasi co-author hanya diperlukan untuk publikasi dengan lebih dari satu penulis.',
                    ]);
                }

                // Repeated confirmation of the unchanged declaration must not rewrite its actor or time.
                if ($this->hasConfirmation($publication)) {
                    return $publication;
                }

                $publication->author_consent_confirmed_at = now();
                $publication->author_consent_confirmed_by = $actor->id;
            } else {
                $publication->author_consent_confirmed_at = null;
                $publication->author_consent_confirmed_by = null;
            }

            if ($publication->isDirty()) {
                $publication->save();
            }

            return $publication->refresh();
        }, 3);
    }

    public function isRequired(Publication $publication): bool
    {
        return $publication->authors()->count() > 1;
    }

    public function hasConfirmation(Publication $publication): bool
    {
        return $publication->author_consent_confirmed_at !== null
            && $publication->author_consent_confirmed_by !== null;
    }

    /**
     * Check only the consent requirement, not all submission requirements.
     * Call after authorship validation with the locked, current publication in the submit transaction.
     */
    public function assertConfirmed(Publication $publication): void
    {
        if ($this->isRequired($publication) && ! $this->hasConfirmation($publication)) {
            throw ValidationException::withMessages([
                'author_consent' => 'Konfirmasikan persetujuan seluruh penulis sebelum mengirim pengajuan.',
            ]);
        }
    }
}
