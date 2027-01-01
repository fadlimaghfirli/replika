<?php

namespace App\Actions\Publications;

use App\Enums\PublicationActivityEvent;
use App\Enums\PublicationStatus;
use App\Models\Publication;
use App\Models\PublicationActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class ManagePublicationCatalog
{
    public function __construct(
        private readonly PublicationCorrectionSnapshot $snapshots,
    ) {}

    public function publish(User $actor, int $publicationId, ?string $note = null): Publication
    {
        return $this->change($actor, $publicationId, true, $note);
    }

    public function unpublish(User $actor, int $publicationId, ?string $note = null): Publication
    {
        return $this->change($actor, $publicationId, false, $note);
    }

    private function change(User $actor, int $publicationId, bool $publish, ?string $note): Publication
    {
        return DB::transaction(function () use ($actor, $publicationId, $publish, $note): Publication {
            $publication = Publication::query()->lockForUpdate()->findOrFail($publicationId);
            $actor = User::query()->findOrFail($actor->id);

            Gate::forUser($actor)->authorize($publish ? 'publishToCatalog' : 'unpublishFromCatalog', $publication);

            if ($publication->status !== PublicationStatus::Approved) {
                throw new RuntimeException('Hanya publikasi yang disetujui dapat dikelola pada katalog.');
            }

            $before = $this->snapshots->catalog($publication);

            if ($publish) {
                $publication->published_at = now();
                $publication->published_by = $actor->id;
                $event = PublicationActivityEvent::CatalogPublished;
            } else {
                $publication->published_at = null;
                $publication->published_by = null;
                $event = PublicationActivityEvent::CatalogUnpublished;
            }

            if (! $publication->save()) {
                throw new RuntimeException('Visibilitas katalog gagal diperbarui.');
            }

            $after = $this->snapshots->catalog($publication);
            $log = new PublicationActivityLog;
            $log->actor_id = $actor->id;
            $log->event = $event;
            $log->note = $note;
            $log->setAttribute('changes', ['before' => $before, 'after' => $after]);

            if ($publication->activityLogs()->save($log) === false) {
                throw new RuntimeException('Riwayat katalog gagal disimpan.');
            }

            return $publication->refresh();
        }, 3);
    }
}
