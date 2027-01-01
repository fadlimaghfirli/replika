<?php

namespace App\Actions\Publications;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class DeletePublicationDraft
{
    /**
     * Archive a draft instead of hard-deleting it. Status history and private
     * files remain attached to the soft-deleted publication for audit/retention.
     */
    public function handle(User $actor, int $publicationId): void
    {
        DB::transaction(function () use ($actor, $publicationId): void {
            $publication = Publication::query()->lockForUpdate()->findOrFail($publicationId);
            $actor = User::query()->findOrFail($actor->id);

            Gate::forUser($actor)->authorize('deleteDraft', $publication);

            $publication->deleted_by = $actor->id;

            if (! $publication->save()) {
                throw new RuntimeException('Informasi penghapusan draft gagal disimpan.');
            }

            if (! $publication->delete()) {
                throw new RuntimeException('Draft gagal diarsipkan.');
            }
        }, 3);
    }
}
