<?php

namespace App\Actions\Publications;

use App\Enums\PublicationFileCategory;
use App\Enums\PublicationType;
use App\Models\Publication;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;

class AssertPublicationFilesComplete
{
    public function __construct(private readonly PublicationFileCleanup $cleanup) {}

    /**
     * Call with the freshly locked publication. The article declaration is not
     * proof of publication; the administrator must examine the actual evidence.
     */
    public function handle(Publication $publication, bool $articleManuscriptShowsPublication = false): void
    {
        $files = $publication->files()->get();
        $errors = [];
        $present = [];
        $total = 0;
        $disk = Storage::disk(UploadPublicationFile::DISK);

        foreach ($files as $file) {
            $key = 'files.'.$file->id;
            $total += $file->size;
            $limit = $file->category->maxSizeInKiB($file->mime_type);
            $extension = match ($file->mime_type) {
                'application/pdf' => 'pdf',
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                default => null,
            };

            if (! $file->category->allows($publication->type) || $limit === null
                || $file->size < 1 || $file->size > $limit * 1024
                || $extension === null || ! str_ends_with($file->path, '.'.$extension)) {
                $errors[$key] = 'Kategori, format, atau ukuran dokumen tidak valid.';

                continue;
            }

            try {
                $this->cleanup->assertManaged($file);
                if (! $disk->exists($file->path) || $disk->size($file->path) !== $file->size) {
                    $errors[$key] = 'Dokumen tidak tersedia atau ukuran fisiknya tidak sesuai.';

                    continue;
                }
            } catch (ValidationException) {
                $errors[$key] = 'Lokasi dokumen tidak valid.';

                continue;
            } catch (FilesystemException $exception) {
                report($exception);
                $errors[$key] = 'Dokumen tidak dapat diperiksa. Silakan coba kembali.';

                continue;
            }

            $present[$file->category->value] = true;
        }

        if ($files->count() > UploadPublicationFile::MAX_FILES || $total > UploadPublicationFile::MAX_TOTAL_BYTES) {
            $errors['files.capacity'] = 'Jumlah atau total ukuran dokumen melebihi batas publikasi.';
        }

        foreach (PublicationFileCategory::cases() as $category) {
            if ($category->isAlwaysRequiredFor($publication->type) && ! isset($present[$category->value])) {
                $errors['files.'.$category->value] = $category->label().' wajib tersedia.';
            }
        }

        if ($publication->type === PublicationType::Article
            && ! isset($present[PublicationFileCategory::PublicationProof->value])
            && ! $articleManuscriptShowsPublication) {
            $errors['files.publication_proof'] = 'Tambahkan bukti penerbitan atau nyatakan bahwa naskah utama sudah memuat bukti terbit resmi.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
