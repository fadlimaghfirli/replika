<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Fortify\AccountLinks;
use App\Actions\Fortify\ResetUserPassword;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AccountLinkNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ActivationController extends Controller
{
    public function __construct(private readonly AccountLinks $links) {}

    public function send(int $id): RedirectResponse
    {
        [$user, $url] = DB::transaction(function () use ($id): array {
            $user = User::query()->lockForUpdate()->findOrFail($id);

            if (! $this->eligible($user)) {
                throw ValidationException::withMessages([
                    'activation' => 'Periksa status akun, identitas, dan alamat email kampus pengguna.',
                ]);
            }

            return [$user, $this->links->issue($user, AccountLinks::ACTIVATION, $user->email)];
        });

        $user->notify(new AccountLinkNotification(
            $url,
            'Aktifkan akun REPLIKA',
            'Administrator telah membuat akun Anda. Buat kata sandi REPLIKA untuk mengaktifkannya.',
            '24 jam',
        ));

        return back()->with('status', 'Email aktivasi telah dikirim.');
    }

    public function show(Request $request, string $link): Response|RedirectResponse
    {
        $user = $this->links->resolve($link, AccountLinks::ACTIVATION);

        if ($user === null || ! $this->eligible($user)) {
            return to_route('login')->with('status', 'Tautan sudah tidak berlaku. Minta administrator mengirim ulang undangan.');
        }

        return Inertia::render('auth/activate', [
            'action' => $request->getRequestUri(),
            'passwordRules' => PasswordRule::defaults()->toPasswordRulesString(),
        ]);
    }

    public function activate(Request $request, string $link, ResetUserPassword $passwords): RedirectResponse
    {
        $input = $request->validate([
            'password' => ['required', 'string', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ]);

        $user = DB::transaction(function () use ($link, $input, $passwords): ?User {
            $user = $this->links->resolve($link, AccountLinks::ACTIVATION, true);

            if ($user === null || ! $this->eligible($user)) {
                return null;
            }

            $user->account_status = AccountStatus::Active;
            $user->email_verified_at = now();
            $user->setRememberToken(Str::random(60));
            $passwords->reset($user, $input);
            Password::deleteToken($user);
            $this->links->consume($link);

            return $user;
        });

        if ($user === null) {
            return to_route('login')->with('status', 'Tautan aktivasi sudah tidak berlaku.');
        }

        event(new Verified($user));

        return to_route('login')->with('status', 'Akun sudah aktif. Silakan masuk dengan NIM atau NIDN Anda.');
    }

    private function eligible(User $user): bool
    {
        if ($user->account_status !== AccountStatus::PendingActivation) {
            return false;
        }

        $email = Str::lower($user->email);

        return match ($user->role) {
            UserRole::Mahasiswa => preg_match('/^[0-9]{1,32}@student[.]trunojoyo[.]ac[.]id$/D', $email) === 1
                && $user->studentProfile()->where('nim', Str::before($email, '@'))->exists(),
            UserRole::Dosen => $user->lecturerProfile()->exists()
                && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
                && str_ends_with($email, '@trunojoyo.ac.id'),
            UserRole::Admin => false,
        };
    }
}
