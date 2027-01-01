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

class PublicationFileDownloadController extends Controller
{
    public function __invoke(Publication $publication, string $file, PublicationFileCleanup $cleanup): StreamedResponse
    {
        // Resolve the file through the parent, not through an unrestricted ID lookup.
        $document = $publication->files()->findOrFail($file);
        Gate::authorize('download', $document);

        try {
            $cleanup->assertManaged($document);
        } catch (ValidationException) {
            abort(404);
        }

        $filename = $this->downloadName($document);
        $disk = Storage::disk(UploadPublicationFile::DISK);

        try {
            abort_unless($disk->exists($document->path), 404);
            $stream = $disk->readStream($document->path);
        } catch (FilesystemException $exception) {
            report($exception);
            abort(503, 'Dokumen sementara tidak dapat dibaca.');
        }

        abort_if($stream === null, 503, 'Dokumen sementara tidak dapat dibaca.');

        return response()->streamDownload(function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, $filename, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function downloadName(PublicationFile $file): string
    {
        $original = basename(str_replace('\\', '/', $file->original_name));
        $stem = Str::ascii(pathinfo($original, PATHINFO_FILENAME));
        $stem = trim(preg_replace('/[^A-Za-z0-9._ -]/', '_', $stem) ?? '', ' ._');
        $stem = rtrim(substr($stem, 0, 180), ' .');
        $extension = pathinfo($file->path, PATHINFO_EXTENSION);

        return ($stem === '' ? 'dokumen-'.$file->id : $stem).'.'.$extension;
    }
}
