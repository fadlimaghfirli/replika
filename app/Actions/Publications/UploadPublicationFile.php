<?php

namespace App\Actions\Publications;

use App\Enums\PublicationFileCategory;
use App\Models\Publication;
use App\Models\PublicationFile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class UploadPublicationFile
{
    public const DISK = 'publication_documents';

    public const MAX_FILES = 10;

    public const MAX_TOTAL_BYTES = 100 * 1024 * 1024;

    public function __construct(
        private readonly ManagePublicationAuthors $authors,
        private readonly ValidatePublicationUpload $validator,
        private readonly PublicationFileCleanup $cleanup,
    ) {}

    /**
     * Upload one document. The production caller must not wrap this action in an
     * outer database transaction: filesystem writes cannot be rolled back by SQL.
     * The actor is the authenticated user; category is resolved by server code.
     */
    public function upload(User $actor, int $publicationId, PublicationFileCategory $category, UploadedFile $file): PublicationFile
    {
        return $this->store($actor, $publicationId, $category, $file, null);
    }

    /** Replace a document with a new record, preserving its category. */
    public function replace(User $actor, int $publicationId, int $fileId, UploadedFile $file): PublicationFile
    {
        return $this->store($actor, $publicationId, null, $file, $fileId);
    }

    private function store(User $actor, int $publicationId, ?PublicationFileCategory $category, UploadedFile $file, ?int $fileId): PublicationFile
    {
        $path = null;

        try {
            // No automatic retries around filesystem side effects.
            return DB::transaction(function () use ($actor, $publicationId, $category, $file, $fileId, &$path): PublicationFile {
                $publication = Publication::query()->lockForUpdate()->findOrFail($publicationId);
                $actor = User::query()->findOrFail($actor->id);
                $this->authors->authorizeEditable($actor, $publication);

                $previous = $fileId === null ? null : $publication->files()->findOrFail($fileId);
                if ($previous !== null) {
                    $this->cleanup->assertManaged($previous);
                    $category = $previous->category;
                }

                if ($category === null || ! $category->allows($publication->type)) {
                    throw ValidationException::withMessages(['category' => 'Kategori dokumen tidak sesuai dengan jenis publikasi.']);
                }

                if ($previous === null && $publication->files()->count() >= self::MAX_FILES) {
                    throw ValidationException::withMessages(['file' => 'Jumlah berkas maksimal 10 per publikasi.']);
                }

                $data = $this->validator->inspect($file, $category);
                $total = (int) $publication->files()->sum('size') - ($previous->size ?? 0);
                if ($total + $data['size'] > self::MAX_TOTAL_BYTES) {
                    throw ValidationException::withMessages(['file' => 'Total ukuran berkas maksimal 100 MB per publikasi.']);
                }

                $disk = Storage::disk(self::DISK);
                $candidate = $publication->id.'/'.$category->value.'/'.Str::uuid().'.'.$data['extension'];
                if ($disk->exists($candidate)) {
                    throw new RuntimeException('Lokasi berkas baru sudah digunakan.');
                }

                $stream = fopen($data['source'], 'rb');
                if ($stream === false) {
                    throw new RuntimeException('Berkas unggahan tidak dapat dibuka.');
                }

                // Track only our new path so cleanup never removes an existing document.
                $path = $candidate;
                try {
                    if (! $disk->put($path, $stream, ['visibility' => 'private'])) {
                        throw new RuntimeException('Penyimpanan dokumen publikasi gagal.');
                    }
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }

                $record = new PublicationFile;
                $record->forceFill([
                    'uploaded_by' => $actor->id,
                    'current_version_uploaded_by' => $actor->id,
                    'category' => $category,
                    'original_name' => $data['original_name'],
                    'path' => $path,
                    'disk' => self::DISK,
                    'mime_type' => $data['mime_type'],
                    'size' => $data['size'],
                    'checksum' => $data['checksum'],
                    'is_public' => false,
                ]);
                $publication->files()->save($record);
                if (! $record->exists) {
                    throw new RuntimeException('Metadata dokumen publikasi gagal disimpan.');
                }

                $publication->author_consent_confirmed_at = null;
                $publication->author_consent_confirmed_by = null;
                if ($publication->isDirty() && ! $publication->save()) {
                    throw new RuntimeException('Pembatalan konfirmasi penulis gagal disimpan.');
                }

                if ($previous !== null) {
                    if (! $previous->delete()) {
                        throw new RuntimeException('Metadata dokumen lama gagal dihapus.');
                    }

                    // Never remove the old bytes until the outermost production commit.
                    $oldPath = $previous->path;
                    DB::afterCommit(fn () => $this->cleanup->removeIfUnreferenced($oldPath));
                }

                return $record;
            });
        } catch (Throwable $exception) {
            if ($path !== null) {
                $this->cleanup->removeIfUnreferenced($path);
            }

            throw $exception;
        }
    }
}
