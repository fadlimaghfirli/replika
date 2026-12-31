<?php

namespace App\Http\Controllers\Settings;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => true,
            'canChangeEmail' => $user->role === UserRole::Admin,
            'recoveryEmail' => $user->recovery_email,
            'recoveryVerified' => $user->recovery_email_verified_at !== null,
            'recoveryStatus' => $request->session()->get('recovery_status'),
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $user->fill($request->safe()->only(['name', 'email']));

        if ($user->isDirty('email')) {
            if ($user->role !== UserRole::Admin) {
                throw ValidationException::withMessages(['email' => 'Email kampus dikelola oleh administrator.']);
            }

            if (User::query()->where('recovery_email', $user->email)->exists()) {
                throw ValidationException::withMessages(['email' => 'Alamat ini digunakan untuk pemulihan akun.']);
            }

            $user->email_verified_at = null;
        }

        $user->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    // Pertahankan rute lama untuk permintaan dari halaman yang masih tersimpan di browser.
    public function destroy(): never
    {
        abort(403, 'Akun REPLIKA hanya dapat dinonaktifkan oleh administrator.');
    }
}
