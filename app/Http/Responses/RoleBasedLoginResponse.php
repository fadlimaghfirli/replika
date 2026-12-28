<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class RoleBasedLoginResponse implements LoginResponseContract
{
    /**
     * Create an HTTP response after successful authentication.
     *
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return response()->json([
                'two_factor' => false,
            ]);
        }

        $user = $request->user();

        abort_unless($user instanceof User, Response::HTTP_FORBIDDEN);

        return redirect()->route(
            $user->role->dashboardRouteName(),
        );
    }
}
