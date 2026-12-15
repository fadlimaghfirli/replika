<?php

namespace App\Http\Middleware;

use App\Models\Author;
use App\Models\Publikasi;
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
                    ? Author::query()
                        ->where('user_id', $request->user()->id)
                        ->where('status_klaim', 'pending')
                        ->count()
                    : 0,
                'pending_validations_count' => fn (): int => $request->user()?->isAdmin()
                    ? Publikasi::query()->where('status_validasi', 'pending')->count()
                    : 0,
            ],
        ];
    }
}
