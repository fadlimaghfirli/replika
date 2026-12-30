<?php

namespace App\Actions\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class UserImportPreviewStore
{
    private const DIRECTORY = 'user-import-previews';

    public const TTL_MINUTES = 30;

    /**
     * @param  array<string, mixed>  $preview
     * @return array<string, mixed>
     */
    public function put(Request $request, array $preview): array
    {
        $id = (string) Str::uuid();
        $payload = [...$preview, 'preview_id' => $id, 'expires_at' => now()->addMinutes(self::TTL_MINUTES)->toIso8601String()];
        $disk = Storage::disk('local');
        if (! $disk->put($this->path($request, $id), Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR)))) {
            throw new RuntimeException('Pratinjau tidak dapat disimpan.');
        }

        return $payload;
    }

    /** @return array<string, mixed> */
    public function get(Request $request, string $id): array
    {
        $disk = Storage::disk('local');
        $path = $this->path($request, $id);
        abort_unless($disk->exists($path), 404);
        $raw = $disk->get($path);
        abort_if($raw === null, 404);
        $payload = json_decode(Crypt::decryptString($raw), true, 512, JSON_THROW_ON_ERROR);
        abort_unless(is_array($payload) && is_string($payload['expires_at'] ?? null), 404);
        if (now()->greaterThanOrEqualTo(Carbon::parse($payload['expires_at']))) {
            $disk->delete($path);
            abort(410, 'Pratinjau telah kedaluwarsa. Unggah ulang file.');
        }

        return $payload;
    }

    public function discard(Request $request, string $id): void
    {
        Storage::disk('local')->delete($this->path($request, $id));
    }

    public function purgeExpired(): void
    {
        $disk = Storage::disk('local');
        $cutoff = now()->subMinutes(self::TTL_MINUTES)->timestamp;
        foreach ($disk->files(self::DIRECTORY) as $file) {
            if (str_ends_with($file, '.enc') && $disk->lastModified($file) <= $cutoff) {
                $disk->delete($file);
            }
        }
    }

    private function path(Request $request, string $id): string
    {
        abort_unless(Str::isUuid($id), 404);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $owner = hash('sha256', $user->id.'|'.$request->session()->getId().'|'.$id);

        return self::DIRECTORY.'/'.$owner.'.enc';
    }
}
