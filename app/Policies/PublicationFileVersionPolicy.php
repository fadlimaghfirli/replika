<?php

namespace App\Policies;

use App\Models\PublicationFileVersion;
use App\Models\User;

class PublicationFileVersionPolicy
{
    public function __construct(private readonly PublicationPolicy $publications) {}

    public function download(User $user, PublicationFileVersion $version): bool
    {
        $publication = $version->publication()->firstOrFail();

        // Archived documents are audit evidence and are restricted to verified admins.
        return $this->publications->viewActivityLogs($user, $publication)
            && $version->category->allows($publication->type);
    }
}
