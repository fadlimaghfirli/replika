<?php

namespace App\Policies;

use App\Enums\AcademicStatus;
use App\Enums\AccountStatus;
use App\Enums\PublicationStatus;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\User;

class PublicationPolicy
{
    /**
     * Permission to enter a listing, not to see every record in it.
     */
    public function viewAny(User $user): bool
    {
        return $this->canAccess($user);
    }

    public function create(User $user): bool
    {
        return $this->canAccess($user);
    }

    public function view(User $user, Publication $publication): bool
    {
        if ($this->manageSubmission($user, $publication)) {
            return true;
        }

        if (! $this->canAccess($user) || $publication->status === PublicationStatus::Draft || $publication->submitted_at === null) {
            return false;
        }

        // A current internal co-author may read only after the first submission.
        // Query the relation instead of trusting a previously loaded author list.
        return $publication->authors()->where('user_id', $user->id)->exists();
    }

    /**
     * Actor/ownership check only. Mutation additionally requires an editable status.
     * Used by existing actions to distinguish forbidden actors (403) from locked status (422).
     */
    public function manageSubmission(User $user, Publication $publication): bool
    {
        if (! $this->canAccess($user)) {
            return false;
        }

        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $publication->submitted_for === $user->id
            || ($publication->submitted_for === null
                && $publication->created_by === $user->id
                && $publication->status === PublicationStatus::Draft);
    }

    public function update(User $user, Publication $publication): bool
    {
        return $this->manageSubmission($user, $publication)
            && in_array($publication->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired], true);
    }

    /** Only an actor allowed to manage an unsubmitted draft may archive it. */
    public function deleteDraft(User $user, Publication $publication): bool
    {
        return $publication->status === PublicationStatus::Draft
            && $publication->submitted_at === null
            && $this->manageSubmission($user, $publication);
    }

    /** Actor permission only; the workflow checks status and completeness separately. */
    public function submit(User $user, Publication $publication): bool
    {
        return $this->manageSubmission($user, $publication)
            && ($user->role === UserRole::Admin || $publication->submitted_for === $user->id);
    }

    /** Actor permission only; a reviewer must still follow the transition rules. */
    public function validateSubmission(User $user, Publication $publication): bool
    {
        return $user->role === UserRole::Admin && $this->manageSubmission($user, $publication);
    }

    /** Internal audit history is not part of a co-author's ordinary read access. */
    public function viewActivityLogs(User $user, Publication $publication): bool
    {
        return $this->validateSubmission($user, $publication);
    }

    /** Approved corrections are separate from ordinary wizard updates. */
    public function correctApproved(User $user, Publication $publication): bool
    {
        return $publication->status === PublicationStatus::Approved
            && $this->validateSubmission($user, $publication);
    }

    public function publishToCatalog(User $user, Publication $publication): bool
    {
        return $this->canAccess($user)
            && $user->role === UserRole::Admin
            && $publication->status === PublicationStatus::Approved
            && $publication->published_at === null
            && $publication->published_by === null;
    }

    public function unpublishFromCatalog(User $user, Publication $publication): bool
    {
        return $this->canAccess($user)
            && $user->role === UserRole::Admin
            && $publication->status === PublicationStatus::Approved
            && $publication->published_at !== null
            && $publication->published_by !== null;
    }

    private function canAccess(User $user): bool
    {
        if ($user->account_status !== AccountStatus::Active || ! $user->hasVerifiedEmail()) {
            return false;
        }

        return match ($user->role) {
            UserRole::Admin => true,
            UserRole::Mahasiswa => $user->studentProfile()->whereIn('academic_status', [AcademicStatus::Active->value, AcademicStatus::Alumni->value])->exists(),
            UserRole::Dosen => $user->lecturerProfile()->exists(),
        };
    }
}
