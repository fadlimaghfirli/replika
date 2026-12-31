<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Fortify\AccountLinks;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AccountLinkNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RecoveryEmailController extends Controller
{
    public function __construct(private readonly AccountLinks $links) {}

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $email = $request->input('recovery_email');
        $request->merge(['recovery_email' => is_string($email) ? Str::lower(trim($email)) : null]);
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'recovery_email' => [
                'bail', 'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email'),
                Rule::unique('users', 'recovery_email')->ignore($user),
            ],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'recovery_email.unique' => 'Gunakan alamat pribadi lain yang belum terdaftar.',
        ]);

        $address = $data['recovery_email'];
        $url = DB::transaction(function () use ($user, $address): ?string {
            $owner = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($owner->recovery_email === $address && $owner->recovery_email_verified_at !== null) {
                return null;
            }

            $this->revoke($owner);
            $owner->recovery_email = $address;
            $owner->recovery_email_verified_at = null;
            $owner->save();

            return $this->links->issue($owner, AccountLinks::RECOVERY, $address);
        });

        if ($url === null) {
            return back()->with('recovery_status', 'Email pemulihan sudah terverifikasi.');
        }

        Notification::route('mail', $address)->notify(new AccountLinkNotification(
            $url,
            'Verifikasi email pemulihan',
            'Konfirmasikan alamat ini untuk menerima tautan pemulihan kata sandi REPLIKA.',
            '24 jam',
        ));

        return back()->with('recovery_status', 'Periksa kotak masuk email pribadi Anda dan buka tautan verifikasi.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'string', 'current_password:web']]);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        DB::transaction(function () use ($user): void {
            $owner = User::query()->lockForUpdate()->findOrFail($user->id);
            $owner->recovery_email = null;
            $owner->recovery_email_verified_at = null;
            $owner->save();
            $this->revoke($owner);
        });

        return back()->with('recovery_status', 'Email pemulihan telah dihapus.');
    }

    public function show(Request $request, string $link): Response|RedirectResponse
    {
        $owner = $this->links->resolve($link, AccountLinks::RECOVERY);

        if ($owner === null || $owner->id !== (int) Auth::id()) {
            return to_route('profile.edit')->with('recovery_status', 'Tautan tidak berlaku untuk akun ini.');
        }

        return Inertia::render('auth/verify-recovery-email', ['action' => $request->getRequestUri()]);
    }

    public function verify(string $link): RedirectResponse
    {
        $verified = DB::transaction(function () use ($link): bool {
            $owner = $this->links->resolve($link, AccountLinks::RECOVERY, true);

            if ($owner === null || $owner->id !== (int) Auth::id()) {
                return false;
            }

            $owner->recovery_email_verified_at = now();
            $owner->save();
            $this->links->consume($link);

            return true;
        });

        return to_route('profile.edit')->with('recovery_status', $verified
            ? 'Email pemulihan berhasil diverifikasi.'
            : 'Tautan tidak berlaku untuk akun ini.');
    }

    private function revoke(User $user): void
    {
        DB::table('account_email_links')->where('user_id', $user->id)
            ->where('purpose', AccountLinks::RECOVERY)->delete();
        Password::deleteToken($user);
    }
}
