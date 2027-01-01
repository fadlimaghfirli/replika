<?php

namespace App\Http\Controllers\Publications;

use App\Actions\Publications\PublicationFileCleanup;
use App\Actions\Publications\UploadPublicationFile;
use App\Http\Controllers\Controller;
use App\Models\Publication;
use App\Models\PublicationFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicationFilePreviewController extends Controller
{
    public function __invoke(
        Publication $publication,
        string $file,
        PublicationFileCleanup $cleanup,
    ): StreamedResponse {
        $document = $publication->files()->findOrFail($file);
        Gate::authorize('preview', $document);

        if (! in_array($document->mime_type, ['application/pdf', 'image/jpeg', 'image/png'], true)
            || ! in_array($document->mime_type, $document->category->allowedMimeTypes(), true)) {
            abort(415, 'Pratinjau tidak tersedia untuk format dokumen ini.');
        }

        try {
            $cleanup->assertManaged($document);
        } catch (ValidationException) {
            abort(404);
        }

        $disk = Storage::disk(UploadPublicationFile::DISK);

        try {
            abort_unless($disk->exists($document->path), 404);
            $stream = $disk->readStream($document->path);
        } catch (FilesystemException $exception) {
            report($exception);
            abort(503, 'Dokumen sementara tidak dapat dibaca.');
        }

        abort_unless(is_resource($stream), 503, 'Dokumen sementara tidak dapat dibaca.');

        return response()->stream(function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }, 200, [
            'Content-Type' => $document->mime_type,
            'Content-Length' => (string) $document->size,
            'Content-Disposition' => 'inline; filename="'.$this->safeFilename($document).'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    private function safeFilename(PublicationFile $file): string
    {
        $original = basename(str_replace('\\', '/', $file->original_name));
        $stem = Str::ascii(pathinfo($original, PATHINFO_FILENAME));
        $stem = trim(preg_replace('/[^A-Za-z0-9._ -]/', '_', $stem) ?? '', ' ._');
        $stem = rtrim(substr($stem, 0, 160), ' .');
        $extension = match ($file->mime_type) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => 'bin',
        };

        return ($stem === '' ? 'dokumen-'.$file->id : $stem).'.'.$extension;
    }
}
