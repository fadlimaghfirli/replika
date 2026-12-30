<?php

namespace App\Http\Middleware;

use App\Actions\Fortify\AuthenticateUser;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function __construct(private readonly AuthenticateUser $authentication) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $this->authentication->allowsAccess($user)) {
            Auth::logout();

            return $this->endSession($request);
        }

        // Periksa kembali akun jika status berubah setelah pemeriksaan kata sandi.
        if ($request->routeIs('two-factor.login', 'two-factor.login.store') && $request->session()->has('login.id')) {
            $id = $request->session()->get('login.id');
            $pending = is_int($id) || is_string($id) ? User::query()->find($id) : null;

            if ($pending === null || ! $this->authentication->allowsAccess($pending)) {
                return $this->endSession($request);
            }
        }

        return $next($request);
    }

    private function endSession(Request $request): Response
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Sesi berakhir. Silakan hubungi administrator jika Anda memerlukan bantuan.');
    }
}
