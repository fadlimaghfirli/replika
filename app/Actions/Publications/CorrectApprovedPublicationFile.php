<?php

namespace App\Actions\Publications;

use App\Enums\PublicationActivityEvent;
use App\Models\Publication;
use App\Models\PublicationActivityLog;
use App\Models\PublicationFile;
use App\Models\PublicationFileVersion;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/** Creates an immutable archive version while replacing an approved publication file. */
class CorrectApprovedPublicationFile
{
    public function __construct(
        private readonly ManagePublicationAuthors $authors,
        private readonly ManagePublicationConsent $consent,
        private readonly ValidatePublicationUpload $validator,
        private readonly PublicationFileCleanup $cleanup,
        private readonly PublicationTransitionRules $rules,
    ) {}

    public function handle(
        User $actor,
        int $publicationId,
        int $fileId,
        int $expectedLogId,
        ?int $expectedActivityLogId,
        UploadedFile $upload,
        string $note,
        bool $authorConsentConfirmed = false,
    ): PublicationFile {
        $newPath = null;

        try {
            return DB::transaction(function () use (
                $actor,
                $publicationId,
                $fileId,
                $expectedLogId,
                $expectedActivityLogId,
                $upload,
                $note,
                $authorConsentConfirmed,
                &$newPath,
            ): PublicationFile {
                $publication = Publication::query()->lockForUpdate()->findOrFail($publicationId);
                $actor = User::query()->findOrFail($actor->id);
                Gate::forUser($actor)->authorize('correctApproved', $publication);
                $this->rules->assertCurrentLog($publication, $expectedLogId);

                $latestActivity = $publication->activityLogs()->reorder('id', 'desc')->first();
                if ($latestActivity?->id !== $expectedActivityLogId) {
                    throw ValidationException::withMessages([
                        'activity_log' => 'Riwayat aktivitas telah berubah. Muat ulang halaman sebelum melakukan koreksi.',
                    ]);
                }

                $note = $this->normalizeNote($note);
                $document = $publication->files()->lockForUpdate()->findOrFail($fileId);
                $this->cleanup->assertManaged($document);

                if (! $document->category->allows($publication->type)) {
                    throw ValidationException::withMessages(['file' => 'Kategori dokumen tidak sesuai dengan jenis publikasi.']);
                }

                $this->assertStoredDocumentIntact($document);
                $this->authors->assertComplete($publication);
                if ($this->consent->isRequired($publication) && ! $authorConsentConfirmed) {
                    throw ValidationException::withMessages([
                        'author_consent' => 'Konfirmasikan kembali persetujuan seluruh penulis atas dokumen yang dikoreksi.',
                    ]);
                }

                $data = $this->validator->inspect($upload, $document->category);
                $total = (int) $publication->files()->sum('size') - $document->size;
                if ($total + $data['size'] > UploadPublicationFile::MAX_TOTAL_BYTES) {
                    throw ValidationException::withMessages(['file' => 'Total ukuran berkas maksimal 100 MB per publikasi.']);
                }

                $beforeFile = $this->fileSnapshot($document);
                $beforeCatalog = [
                    'published_at' => $publication->published_at?->toISOString(),
                    'published_by' => $publication->published_by,
                ];
                $wasPublished = $publication->published_at !== null;

                $disk = Storage::disk(UploadPublicationFile::DISK);
                $candidate = $publication->id.'/'.$document->category->value.'/'.Str::uuid().'.'.$data['extension'];
                if ($disk->exists($candidate)) {
                    throw new RuntimeException('Lokasi berkas baru sudah digunakan.');
                }

                $stream = fopen($data['source'], 'rb');
                if ($stream === false) {
                    throw new RuntimeException('Berkas unggahan tidak dapat dibuka.');
                }

                $newPath = $candidate;
                try {
                    if (! $disk->put($candidate, $stream, ['visibility' => 'private'])) {
                        throw new RuntimeException('Penyimpanan dokumen publikasi gagal.');
                    }
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }

                $version = new PublicationFileVersion;
                $version->forceFill([
                    'publication_id' => $publication->id,
                    'publication_file_id' => $document->id,
                    'version' => $document->current_version,
                    'category' => $document->category,
                    'uploaded_by' => $document->current_version_uploaded_by ?? $document->uploaded_by,
                    'replaced_by' => $actor->id,
                    'original_name' => $document->original_name,
                    'path' => $document->path,
                    'disk' => $document->disk,
                    'mime_type' => $document->mime_type,
                    'size' => $document->size,
                    'checksum' => $document->checksum,
                    'reason' => $note,
                ]);
                if ($publication->fileVersions()->save($version) === false) {
                    throw new RuntimeException('Arsip versi dokumen lama gagal disimpan.');
                }

                $document->forceFill([
                    'original_name' => $data['original_name'],
                    'path' => $candidate,
                    'disk' => UploadPublicationFile::DISK,
                    'mime_type' => $data['mime_type'],
                    'size' => $data['size'],
                    'checksum' => $data['checksum'],
                    'current_version' => $document->current_version + 1,
                    'current_version_uploaded_by' => $actor->id,
                    'is_public' => false,
                ]);
                if (! $document->save()) {
                    throw new RuntimeException('Dokumen pengganti gagal disimpan.');
                }

                if ($this->consent->isRequired($publication)) {
                    $publication->author_consent_confirmed_at = now();
                    $publication->author_consent_confirmed_by = $actor->id;
                } else {
                    $publication->author_consent_confirmed_at = null;
                    $publication->author_consent_confirmed_by = null;
                }

                $publication->published_at = null;
                $publication->published_by = null;
                if ($publication->isDirty() && ! $publication->save()) {
                    throw new RuntimeException('Status konfirmasi atau visibilitas katalog gagal diperbarui.');
                }

                $afterFile = $this->fileSnapshot($document->refresh());
                $this->appendActivity($publication, $actor, PublicationActivityEvent::Correction, $note, $beforeFile, $afterFile);

                if ($wasPublished) {
                    $afterCatalog = [
                        'published_at' => null,
                        'published_by' => null,
                    ];
                    $this->appendActivity($publication, $actor, PublicationActivityEvent::CatalogUnpublished, $note, $beforeCatalog, $afterCatalog);
                }

                return $document->refresh();
            });
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                $this->cleanup->removeIfUnreferenced($newPath);
            }

            throw $exception;
        }
    }

    private function normalizeNote(string $note): string
    {
        $normalized = preg_replace('/\A[\s\p{Z}]+|[\s\p{Z}]+\z/u', '', $note);
        if ($normalized === null || $normalized === '' || mb_strlen($normalized) > PublicationActivityLog::MAX_NOTE_LENGTH) {
            throw ValidationException::withMessages([
                'note' => 'Alasan koreksi wajib diisi, berupa teks valid, maksimal 5.000 karakter.',
            ]);
        }

        return $normalized;
    }

    private function assertStoredDocumentIntact(PublicationFile $document): void
    {
        $disk = Storage::disk($document->disk);
        if (! $disk->exists($document->path)) {
            throw ValidationException::withMessages(['file' => 'Dokumen aktif tidak ditemukan sehingga tidak dapat diarsipkan.']);
        }

        $stream = $disk->readStream($document->path);
        if (! is_resource($stream)) {
            throw ValidationException::withMessages(['file' => 'Dokumen aktif tidak dapat dibaca untuk pengarsipan.']);
        }

        try {
            $context = hash_init('sha256');
            $bytes = hash_update_stream($context, $stream);
            $checksum = hash_final($context);
        } finally {
            fclose($stream);
        }

        if ($bytes !== $document->size || ! hash_equals($document->checksum, $checksum)) {
            throw ValidationException::withMessages(['file' => 'Integritas dokumen aktif tidak sesuai dengan metadata.']);
        }
    }

    /** @return array<string, int|string> */
    private function fileSnapshot(PublicationFile $document): array
    {
        return [
            'file_id' => $document->id,
            'version' => $document->current_version,
            'category' => $document->category->value,
            'original_name' => $document->original_name,
            'mime_type' => $document->mime_type,
            'size' => $document->size,
            'checksum' => $document->checksum,
        ];
    }

    /** @param array<string, mixed> $before
     * @param  array<string, mixed>  $after
     */
    private function appendActivity(
        Publication $publication,
        User $actor,
        PublicationActivityEvent $event,
        string $note,
        array $before,
        array $after,
    ): void {
        $log = new PublicationActivityLog;
        $log->actor_id = $actor->id;
        $log->event = $event;
        $log->note = $note;
        $log->setAttribute('changes', ['before' => $before, 'after' => $after]);
        if ($publication->activityLogs()->save($log) === false) {
            throw new RuntimeException('Riwayat koreksi dokumen gagal disimpan.');
        }
    }
}
