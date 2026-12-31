<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Fortify\AuthenticateUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AccountLinkNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Inertia\Response;

use function Illuminate\Support\defer;

class PasswordRecoveryController extends Controller
{
    public function __construct(private readonly AuthenticateUser $authentication) {}

    public function create(Request $request): Response
    {
        return Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'channel' => ['required', 'in:primary,recovery'],
        ]);

        defer(function () use ($data): void {
            $user = $this->authentication->findByIdentity(trim($data['login']));
            $channel = $data['channel'];

            if ($user === null || $this->recipient($user, $channel) === null) {
                return;
            }

            Password::sendResetLink(['id' => $user->id], function (User $owner, string $token) use ($channel): string {
                $address = $this->recipient($owner, $channel);

                if ($address === null) {
                    return Password::InvalidUser;
                }

                $minutes = (int) config('auth.passwords.users.expire', 60);
                $path = URL::temporarySignedRoute('password.reset', now()->addMinutes($minutes), [
                    'token' => $token,
                    'owner' => $owner->id,
                    'channel' => $channel,
                    'recipient' => hash('sha256', $address),
                ], absolute: false);

                Notification::route('mail', $address)->notify(new AccountLinkNotification(
                    rtrim((string) config('app.url'), '/').$path,
                    'Atur ulang kata sandi',
                    'Kami menerima permintaan untuk mengatur ulang kata sandi akun REPLIKA Anda.',
                    $minutes.' menit',
                ));

                return Password::ResetLinkSent;
            });
        });

        return back()->with('status', 'Jika akun memenuhi syarat, tautan akan dikirim ke alamat terverifikasi yang dipilih.');
    }

    public function edit(Request $request, string $token): Response|RedirectResponse
    {
        $owner = $this->resolve($request);

        if ($owner === null || ! Password::tokenExists($owner, $token)) {
            return $this->invalidLink();
        }

        return Inertia::render('auth/reset-password', [
            'action' => $request->getRequestUri(),
            'passwordRules' => PasswordRule::defaults()->toPasswordRulesString(),
        ]);
    }

    public function update(Request $request, string $token, ResetUserPassword $passwords): RedirectResponse
    {
        $input = $request->validate([
            'password' => ['required', 'string', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ]);

        $updated = DB::transaction(function () use ($request, $token, $input, $passwords): ?User {
            $user = $this->resolve($request, true);

            if ($user === null) {
                return null;
            }

            $status = Password::reset(
                ['id' => $user->id, 'token' => $token, ...$input],
                function (User $owner, string $password) use ($passwords, $input): void {
                    $owner->setRememberToken(Str::random(60));
                    $passwords->reset($owner, [
                        'password' => $password,
                        'password_confirmation' => $input['password_confirmation'],
                    ]);
                }
            );

            if ($status !== Password::PasswordReset) {
                return null;
            }

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table((string) config('session.table', 'sessions'))
                    ->where('user_id', $user->id)->delete();
            }

            return $user->refresh();
        });

        if ($updated === null) {
            return $this->invalidLink();
        }

        event(new PasswordReset($updated));

        return to_route('login')->with('status', 'Kata sandi berhasil diubah. Silakan masuk kembali.');
    }

    private function resolve(Request $request, bool $lock = false): ?User
    {
        $query = User::query()->whereKey($request->query('owner'));

        if ($lock) {
            $query->lockForUpdate();
        }

        $user = $query->first();

        if ($user === null) {
            return null;
        }

        $address = $this->recipient($user, (string) $request->query('channel'));

        return $address !== null && hash('sha256', $address) === $request->query('recipient') ? $user : null;
    }

    private function recipient(User $user, string $channel): ?string
    {
        if (! $this->authentication->allowsAccess($user)) {
            return null;
        }

        return match ($channel) {
            'primary' => $user->email_verified_at !== null ? $user->email : null,
            'recovery' => $user->recovery_email_verified_at !== null ? $user->recovery_email : null,
            default => null,
        };
    }

    private function invalidLink(): RedirectResponse
    {
        return to_route('password.request')->with('status', 'Tautan sudah tidak berlaku. Silakan minta tautan baru.');
    }
}
