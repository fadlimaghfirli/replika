<?php

namespace App\Actions\Publications;

use App\Enums\PublicationFileCategory;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ValidatePublicationUpload
{
    /**
     * Inspect the actual temporary file, not the client MIME or reported size.
     * This is format screening, not full document parsing or malware scanning.
     *
     * @return array{source: string, original_name: string, mime_type: string, extension: string, size: int, checksum: string}
     */
    public function inspect(UploadedFile $file, PublicationFileCategory $category): array
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages(['file' => 'Unggahan berkas gagal atau tidak valid.']);
        }

        $source = $file->getRealPath();
        if ($source === false || ! is_file($source) || ! is_readable($source)) {
            throw ValidationException::withMessages(['file' => 'Berkas unggahan tidak dapat dibaca.']);
        }

        clearstatcache(true, $source);
        $size = filesize($source);
        if ($size === false || $size < 1 || $size > 20 * 1024 * 1024) {
            throw ValidationException::withMessages(['file' => 'Berkas kosong atau melebihi batas 20 MB.']);
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($source);
        $limit = is_string($mime) ? $category->maxSizeInKiB($mime) : null;

        if ($limit === null) {
            throw ValidationException::withMessages(['file' => 'Isi berkas tidak sesuai format yang diizinkan untuk kategori ini.']);
        }

        if ($size > $limit * 1024) {
            throw ValidationException::withMessages(['file' => 'Ukuran berkas melebihi batas untuk format tersebut.']);
        }

        $extension = match ($mime) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => throw ValidationException::withMessages(['file' => 'Format berkas tidak didukung.']),
        };

        $clientExtension = strtolower($file->getClientOriginalExtension());
        $allowedExtensions = $extension === 'jpg' ? ['jpg', 'jpeg'] : [$extension];
        if (! in_array($clientExtension, $allowedExtensions, true)) {
            throw ValidationException::withMessages(['file' => 'Ekstensi berkas tidak sesuai dengan isi berkas.']);
        }

        if ($mime === 'application/pdf') {
            if (file_get_contents($source, false, null, 0, 5) !== '%PDF-') {
                throw ValidationException::withMessages(['file' => 'Header PDF tidak valid.']);
            }
        } else {
            $image = @getimagesize($source);
            if ($image === false || $image['mime'] !== $mime || $image[0] < 1 || $image[1] < 1) {
                throw ValidationException::withMessages(['file' => 'Header gambar tidak valid.']);
            }
        }

        $checksum = hash_file('sha256', $source);
        if ($checksum === false) {
            throw ValidationException::withMessages(['file' => 'Checksum berkas tidak dapat dihitung.']);
        }

        // The supplied filename is display metadata only, never a filesystem path.
        $original = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $original = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $original) ?? '');
        if ($original === '') {
            $original = 'dokumen.'.$extension;
        }

        return [
            'source' => $source,
            'original_name' => Str::limit($original, 255, ''),
            'mime_type' => $mime,
            'extension' => $extension,
            'size' => $size,
            'checksum' => $checksum,
        ];
    }
}
