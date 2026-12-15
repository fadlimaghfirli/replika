<?php

namespace App\Http\Middleware;

use App\Models\Author;
use App\Models\Publikasi;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => fn (): ?array => $request->user()
                    ? [
                        ...$request->user()->only('id', 'name', 'email', 'role'),
                        'foto' => $request->user()->activeProfile()?->foto,
                    ]
                    : null,
            ],
            'flash' => [
                'success' => fn (): ?string => $request->session()->get('success'),
                'error' => fn (): ?string => $request->session()->get('error'),
            ],
            'notifications' => [
                'pending_claims_count' => fn (): int => $request->user()
                    && in_array($request->user()->role, ['mahasiswa', 'dosen'], true)
                    ? Author::query()
                        ->where('user_id', $request->user()->id)
                        ->where('status_klaim', 'pending')
                        ->count()
                    : 0,
                'pending_validations_count' => fn (): int => $request->user()?->isAdmin()
                    ? Publikasi::query()->where('status_validasi', 'pending')->count()
                    : 0,
                'items' => fn (): array => $this->notificationItems($request),
            ],
        ];
    }

    /**
     * @return array<int, array{id: int, title: string, description: string, url: string}>
     */
    private function notificationItems(Request $request): array
    {
        $user = $request->user();

        if ($user === null) {
            return [];
        }

        if ($user->isAdmin()) {
            return Publikasi::query()
                ->where('status_validasi', 'pending')
                ->with([
                    'authors' => fn (HasMany $query) => $query
                        ->orderBy('urutan_author')
                        ->with('user:id,name'),
                ])
                ->latest()
                ->limit(5)
                ->get(['id', 'judul'])
                ->map(fn (Publikasi $publikasi): array => [
                    'id' => $publikasi->id,
                    'title' => $publikasi->judul,
                    'description' => 'Ajuan baru dari '.($publikasi->authors->first()?->user?->name ?? 'mahasiswa'),
                    'url' => route('admin.validasi.show', $publikasi),
                ])
                ->all();
        }

        if ($user->isMahasiswa() || $user->isDosen()) {
            return Author::query()
                ->where('user_id', $user->id)
                ->where('status_klaim', 'pending')
                ->with('publikasi:id,judul')
                ->latest()
                ->limit(5)
                ->get(['id', 'publikasi_id', 'urutan_author'])
                ->map(fn (Author $author): array => [
                    'id' => $author->id,
                    'title' => $author->publikasi->judul,
                    'description' => 'Permintaan klaim kolaborator',
                    'url' => route('klaim.show', $author),
                ])
                ->all();
        }

        return [];
    }
}
