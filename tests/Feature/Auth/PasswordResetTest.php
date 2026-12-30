<?php

use App\Enums\AcademicStatus;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\AccountLinkNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

function replikaPasswordUrl(string $address): string
{
    $url = '';
    Notification::assertSentOnDemand(AccountLinkNotification::class, function ($notification, $channels, $notifiable) use ($address, &$url) {
        if ($notifiable->routes['mail'] !== $address) {
            return false;
        }

        $url = $notification->url;

        return true;
    });

    return $url;
}

beforeEach(function () {
    Notification::fake();
    $this->withoutVite();
    $this->withoutDefer();
});

test('formulir pemulihan bisa dibuka', function () {
    $this->get(route('password.request'))->assertOk();
});

it('mengatur ulang kata sandi menggunakan identitas login dan tautan sekali pakai', function (UserRole $role) {
    $user = User::factory()->withRole($role)->create();
    $login = match ($role) {
        UserRole::Admin => $user->email,
        UserRole::Mahasiswa => $user->studentProfile()->create(['nim' => '230631100001', 'cohort_year' => 2023])->nim,
        UserRole::Dosen => $user->lecturerProfile()->create(['nidn' => '0012345678'])->nidn,
    };

    $this->from(route('password.request'))->post(route('password.email'), [
        'login' => $login, 'channel' => 'primary',
    ])->assertRedirect(route('password.request'))->assertSessionHas('status');

    $url = replikaPasswordUrl($user->email);
    $this->get($url)->assertOk();
    $this->post($url, ['password' => 'KataSandi!Baru1234', 'password_confirmation' => 'salah'])
        ->assertSessionHasErrors('password');
    $this->post($url, [
        'password' => 'KataSandi!Baru1234',
        'password_confirmation' => 'KataSandi!Baru1234',
    ])->assertSessionHasNoErrors()->assertRedirect(route('login'));
    $this->assertGuest();

    $this->post($url, [
        'password' => 'KataSandi!Lain1234',
        'password_confirmation' => 'KataSandi!Lain1234',
    ])->assertRedirect(route('password.request'));
    expect(Hash::check('KataSandi!Baru1234', $user->refresh()->password))->toBeTrue();
})->with([
    'mahasiswa' => [UserRole::Mahasiswa],
    'dosen' => [UserRole::Dosen],
    'admin' => [UserRole::Admin],
]);

it('menolak token palsu dan tautan yang sudah lewat satu jam', function () {
    $user = User::factory()->withRole(UserRole::Admin)->create();
    $this->post(route('password.email'), ['login' => $user->email, 'channel' => 'primary']);
    $url = replikaPasswordUrl($user->email);

    $this->post('/reset-password/token-tidak-valid')->assertForbidden();
    $this->get($url.'&owner=999')->assertForbidden();
    $this->travel(61)->minutes();
    $this->get($url)->assertForbidden();
    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

it('memberi jawaban seragam dan tidak mengirim reset untuk akun yang tidak memenuhi syarat', function () {
    $user = User::factory()->create(['account_status' => AccountStatus::PendingActivation]);
    $profile = $user->studentProfile()->create(['nim' => '230631100001', 'cohort_year' => 2023]);
    $send = function (string $identity) {
        $this->post(route('password.email'), ['login' => $identity, 'channel' => 'primary'])
            ->assertSessionHas('status');

        return session('status');
    };

    $reply = $send('000000000000');
    expect($send($profile->nim))->toBe($reply);
    $user->account_status = AccountStatus::Inactive;
    $user->save();
    expect($send($profile->nim))->toBe($reply);

    $user->account_status = AccountStatus::Active;
    $user->save();
    $profile->update(['academic_status' => AcademicStatus::Inactive]);
    expect($send($profile->nim))->toBe($reply);
    Notification::assertNothingSent();
});

it('memeriksa status akun lagi ketika tautan pemulihan dipakai', function () {
    $user = User::factory()->withRole(UserRole::Dosen)->create();
    $user->lecturerProfile()->create(['nidn' => '0012345678']);
    $this->post(route('password.email'), ['login' => '0012345678', 'channel' => 'primary']);
    $url = replikaPasswordUrl($user->email);

    $user->account_status = AccountStatus::Inactive;
    $user->save();
    $this->post($url, ['password' => 'KataSandi!Baru1234', 'password_confirmation' => 'KataSandi!Baru1234'])
        ->assertRedirect(route('password.request'));
    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

it('hanya mengirim ke alamat cadangan milik pengguna yang sudah diverifikasi', function () {
    $user = User::factory()->withRole(UserRole::Admin)->create(['recovery_email' => 'cadangan@example.test']);
    $request = ['login' => $user->email, 'channel' => 'recovery', 'email' => 'lain@example.test'];
    $this->post(route('password.email'), $request)->assertSessionHas('status');
    Notification::assertNothingSent();

    $user->recovery_email_verified_at = now();
    $user->save();
    $this->post(route('password.email'), $request)->assertSessionHas('status');
    $url = replikaPasswordUrl('cadangan@example.test');
    $this->get($url)->assertOk();

    $user->recovery_email = 'baru@example.test';
    $user->save();
    $this->get($url)->assertRedirect(route('password.request'));
});
