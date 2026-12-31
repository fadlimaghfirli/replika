<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ExecuteUserSpreadsheetImport;
use App\Actions\Admin\UserImportPreviewStore;
use App\Actions\Admin\UserSpreadsheetImportReader;
use App\Actions\Admin\UserSpreadsheetPreview;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class UserSpreadsheetImportController extends Controller
{
    public function preview(Request $request, UserSpreadsheetImportReader $reader, UserSpreadsheetPreview $validator, UserImportPreviewStore $store): JsonResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(['mahasiswa', 'dosen'])],
            'file' => ['required', 'file', 'max:5120', 'extensions:xlsx'],
        ]);
        $file = $request->file('file');
        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            throw ValidationException::withMessages(['file' => 'Unggahan file tidak valid.']);
        }
        $role = UserRole::from((string) $data['role']);
        $preview = $validator->build($reader->read($file->getPathname(), $role));

        return response()->json($store->put($request, ['role' => $role->value, ...$preview]), 200, ['Cache-Control' => 'private, no-store']);
    }

    public function show(Request $request, string $preview, UserImportPreviewStore $store): JsonResponse
    {
        return response()->json($store->get($request, $preview), 200, ['Cache-Control' => 'private, no-store']);
    }

    public function confirm(Request $request, string $preview, ExecuteUserSpreadsheetImport $import): JsonResponse
    {
        $request->validate(['confirmed' => ['required', 'accepted']]);
        $lock = Cache::lock('user-import:'.$preview, 900);
        abort_unless($lock->get(), 409, 'Impor sedang diproses. Periksa daftar pengguna sebelum mencoba kembali.');
        try {
            return response()->json($import->run($request, $preview), 200, ['Cache-Control' => 'private, no-store']);
        } finally {
            $lock->release();
        }
    }

    public function discard(Request $request, string $preview, UserImportPreviewStore $store): Response
    {
        $lock = Cache::lock('user-import:'.$preview, 900);
        abort_unless($lock->get(), 409, 'Impor sedang diproses.');
        try {
            $store->discard($request, $preview);

            return response()->noContent();
        } finally {
            $lock->release();
        }
    }
}
