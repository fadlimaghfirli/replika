<?php

namespace App\Http\Controllers\Publications;

use App\Actions\Publications\PublicationFileCleanup;
use App\Actions\Publications\UploadPublicationFile;
use App\Http\Controllers\Controller;
use App\Models\Publication;
use App\Models\PublicationFileVersion;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicationFileVersionDownloadController extends Controller
{
    public function __invoke(
        Publication $publication,
        string $file,
        string $version,
        PublicationFileCleanup $cleanup,
    ): StreamedResponse {
        $document = $publication->files()->findOrFail($file);
        $archived = $document->versions()->findOrFail($version);
        Gate::authorize('download', $archived);

        try {
            $cleanup->assertManagedVersion($archived);
        } catch (ValidationException) {
            abort(404);
        }

        $disk = Storage::disk(UploadPublicationFile::DISK);
        $filename = $this->downloadName($archived);

        try {
            abort_unless($disk->exists($archived->path), 404);
            $stream = $disk->readStream($archived->path);
        } catch (FilesystemException $exception) {
            report($exception);
            abort(503, 'Arsip dokumen sementara tidak dapat dibaca.');
        }

        abort_unless(is_resource($stream), 503, 'Arsip dokumen sementara tidak dapat dibaca.');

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

    private function downloadName(PublicationFileVersion $version): string
    {
        $original = basename(str_replace('\\', '/', $version->original_name));
        $stem = Str::ascii(pathinfo($original, PATHINFO_FILENAME));
        $stem = trim(preg_replace('/[^A-Za-z0-9._ -]/', '_', $stem) ?? '', ' ._');
        $stem = rtrim(substr($stem, 0, 180), ' .');
        $extension = pathinfo($version->path, PATHINFO_EXTENSION);

        return ($stem === '' ? 'dokumen-versi-'.$version->version : $stem).'.'.$extension;
    }
}
