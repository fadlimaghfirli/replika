<?php

namespace App\Actions\Publications;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DeletePublicationFile
{
    public function __construct(
        private readonly ManagePublicationAuthors $authors,
        private readonly PublicationFileCleanup $cleanup,
    ) {}

    public function delete(User $actor, int $publicationId, int $fileId): void
    {
        DB::transaction(function () use ($actor, $publicationId, $fileId): void {
            $publication = Publication::query()->lockForUpdate()->findOrFail($publicationId);
            $actor = User::query()->findOrFail($actor->id);
            $this->authors->authorizeEditable($actor, $publication);

            $file = $publication->files()->findOrFail($fileId);
            $this->cleanup->assertManaged($file);
            $path = $file->path;

            if (! $file->delete()) {
                throw new RuntimeException('Metadata dokumen gagal dihapus.');
            }

            $publication->author_consent_confirmed_at = null;
            $publication->author_consent_confirmed_by = null;
            if ($publication->isDirty() && ! $publication->save()) {
                throw new RuntimeException('Pembatalan konfirmasi penulis gagal disimpan.');
            }

            DB::afterCommit(fn () => $this->cleanup->removeIfUnreferenced($path));
        });
    }
}
