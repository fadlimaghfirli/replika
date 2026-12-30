<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

function replikaLoginIdentity(User $user): string
{
    return match ($user->role) {
        UserRole::Admin => $user->email,
        UserRole::Mahasiswa => $user->studentProfile()->create([
            'nim' => '230631100001',
            'cohort_year' => 2023,
        ])->nim,
        UserRole::Dosen => $user->lecturerProfile()->create([
            'nidn' => '0012345678',
        ])->nidn,
    };
}

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users are redirected to their role dashboard after login', function (
    UserRole $role,
    string $routeName,
) {
    $user = User::factory()->withRole($role)->create();

    $response = $this->post(route('login.store'), [
        'login' => replikaLoginIdentity($user),
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);

    $response->assertRedirect(route($routeName));
})->with([
    'admin' => [UserRole::Admin, 'admin.dashboard'],
    'mahasiswa' => [UserRole::Mahasiswa, 'mahasiswa.dashboard'],
    'dosen' => [UserRole::Dosen, 'dosen.dashboard'],
]);

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login'), [
        'login' => replikaLoginIdentity($user),
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $response->assertSessionHas('login.id', $user->id);

    $this->assertGuest();
});

test('users completing two factor authentication are redirected to their role dashboard', function (
    UserRole $role,
    string $routeName,
) {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    $user = User::factory()
        ->withRole($role)
        ->withTwoFactor()
        ->create();

    $this->post(route('login.store'), [
        'login' => replikaLoginIdentity($user),
        'password' => 'password',
    ])->assertRedirect(route('two-factor.login'));

    $secret = (string) Fortify::currentEncrypter()->decrypt(
        $user->two_factor_secret,
    );

    $code = app(Google2FA::class)->getCurrentOtp($secret);

    $response = $this->post(route('two-factor.login.store'), [
        'code' => $code,
    ]);

    $this->assertAuthenticatedAs($user);

    $response->assertRedirect(route($routeName));
})->with([
    'admin' => [UserRole::Admin, 'admin.dashboard'],
    'mahasiswa' => [UserRole::Mahasiswa, 'mahasiswa.dashboard'],
    'dosen' => [UserRole::Dosen, 'dosen.dashboard'],
]);

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'login' => replikaLoginIdentity($user),
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('users are rate limited', function () {
    $user = User::factory()->create();

    $identity = replikaLoginIdentity($user);

    RateLimiter::increment(
        md5('login'.implode('|', [$identity, '127.0.0.1'])),
        amount: 5,
    );

    $response = $this->post(route('login.store'), [
        'login' => $identity,
        'password' => 'wrong-password',
    ]);

    $response->assertTooManyRequests();
});
