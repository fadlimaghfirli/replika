<?php

namespace App\Http\Controllers;

use App\Models\DokumenPublikasi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DokumenPublikasiController extends Controller
{
    public function download(Request $request, DokumenPublikasi $dokumen): StreamedResponse
    {
        $this->authorizeAccess($dokumen, $request->user());
        $this->ensureFileExists($dokumen);

        return Storage::disk('public')->download(
            $dokumen->file_path,
            $dokumen->nama_file,
            $this->responseHeaders(),
        );
    }

    public function preview(Request $request, DokumenPublikasi $dokumen): StreamedResponse
    {
        $this->authorizeAccess($dokumen, $request->user());
        $this->ensureFileExists($dokumen);

        return Storage::disk('public')->response(
            $dokumen->file_path,
            $dokumen->nama_file,
            $this->responseHeaders(),
            'inline',
        );
    }

    private function authorizeAccess(DokumenPublikasi $dokumen, ?User $user): void
    {
        if ($dokumen->publikasi->status_validasi === 'approved') {
            return;
        }

        abort_unless(
            $user?->isAdmin() ||
                ($user !== null && $dokumen->publikasi->authors()
                    ->where('user_id', $user->id)
                    ->exists()),
            403,
        );
    }

    private function ensureFileExists(DokumenPublikasi $dokumen): void
    {
        abort_unless(Storage::disk('public')->exists($dokumen->file_path), 404);
    }

    /**
     * @return array<string, string>
     */
    private function responseHeaders(): array
    {
        return [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];
    }
}
