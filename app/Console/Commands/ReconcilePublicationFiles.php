<?php

namespace App\Console\Commands;

use App\Actions\Publications\PublicationFileCleanup;
use App\Actions\Publications\UploadPublicationFile;
use App\Models\Publication;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ReconcilePublicationFiles extends Command
{
    protected $signature = 'publications:reconcile-files {--delete : Hapus orphan terverifikasi yang berumur minimal 24 jam}';

    protected $description = 'Periksa orphan pada penyimpanan privat publikasi; default hanya laporan.';

    public function handle(PublicationFileCleanup $cleanup): int
    {
        $delete = (bool) $this->option('delete');
        $cutoff = now()->subHours(24)->timestamp;
        $disk = Storage::disk(UploadPublicationFile::DISK);
        $candidates = 0;
        $removed = 0;
        $failed = 0;

        try {
            foreach ($disk->allFiles() as $path) {
                $id = $cleanup->publicationId($path);
                if ($id === null) {
                    continue;
                }

                try {
                    DB::transaction(function () use ($id, $path, $disk, $cutoff, $cleanup, $delete, &$candidates, &$removed, &$failed): void {
                        // Serialize with upload/replace/delete on the same publication.
                        Publication::query()->whereKey($id)->lockForUpdate()->first();
                        if (! $disk->exists($path) || $disk->lastModified($path) > $cutoff || $cleanup->isReferenced($path)) {
                            return;
                        }

                        $candidates++;
                        $this->line('Orphan: '.$path);
                        if ($delete) {
                            if ($cleanup->removeIfUnreferenced($path)) {
                                $removed++;
                            } else {
                                $failed++;
                            }
                        }
                    });
                } catch (Throwable $exception) {
                    report($exception);
                    $failed++;
                }
            }
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Pemeriksaan penyimpanan gagal.');

            return self::FAILURE;
        }

        $this->info("Kandidat: {$candidates}; dihapus: {$removed}; gagal: {$failed}");
        if (! $delete) {
            $this->info('Mode pemeriksaan: tidak ada berkas yang dihapus.');
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
