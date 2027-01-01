<?php

namespace App\Policies;

use App\Enums\PublicationFileCategory;
use App\Models\PublicationFile;
use App\Models\User;

class PublicationFilePolicy
{
    public function __construct(private readonly PublicationPolicy $publications) {}

    public function download(User $user, PublicationFile $file): bool
    {
        $publication = $file->publication()->firstOrFail();

        if (! $this->publications->view($user, $publication) || ! $file->category->allows($publication->type)) {
            return false;
        }

        if ($this->publications->manageSubmission($user, $publication)) {
            return true;
        }

        // A co-author's read access does not extend to sensitive supporting evidence.
        return ! in_array($file->category, [PublicationFileCategory::AuthorConsent, PublicationFileCategory::SupportingDocument], true);
    }

    public function preview(User $user, PublicationFile $file): bool
    {
        return $this->download($user, $file);
    }
}
