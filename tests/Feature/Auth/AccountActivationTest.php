<?php

use App\Enums\AcademicStatus;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\AccountLinkNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

function pendingReplikaUser(UserRole $role = UserRole::Mahasiswa): User
{
    $student = $role === UserRole::Mahasiswa;
    $user = User::factory()->withRole($role)->unverified()->create([
        'account_status' => AccountStatus::PendingActivation,
        'email' => $student ? '230631100001@student.trunojoyo.ac.id' : 'dosen.uji@trunojoyo.ac.id',
    ]);

    if ($student) {
        $user->studentProfile()->create([
            'nim' => '230631100001',
            'cohort_year' => 2023,
            'academic_status' => AcademicStatus::Active,
        ]);
    } else {
        $user->lecturerProfile()->create(['nidn' => '0012345678']);
    }

    return $user;
}

beforeEach(function () {
    $this->withoutVite();
    Notification::fake();
});

it('mengaktifkan akun hanya setelah undangan admin dan penyimpanan kata sandi', function (UserRole $role) {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $user = pendingReplikaUser($role);
    Notification::assertNothingSent();

    $this->actingAs($admin)->post(route('admin.users.activation', $user))
        ->assertSessionHasNoErrors()->assertRedirect();
    $url = Notification::sent($user, AccountLinkNotification::class)->sole()->url;
    $this->post(route('logout'));

    $this->get($url)->assertOk();
    $this->get($url)->assertOk();
    expect($user->refresh()->account_status)->toBe(AccountStatus::PendingActivation);

    $this->post($url, ['password' => 'KataSandi!Baru1234', 'password_confirmation' => 'salah'])
        ->assertSessionHasErrors('password');

    $this->post($url, [
        'password' => 'KataSandi!Baru1234',
        'password_confirmation' => 'KataSandi!Baru1234',
    ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

    expect($user->refresh()->account_status)->toBe(AccountStatus::Active)
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('KataSandi!Baru1234', $user->password))->toBeTrue();
    $this->assertGuest();
    $this->assertDatabaseCount('account_email_links', 0);

    $this->post($url, [
        'password' => 'TidakBoleh!Baru1234',
        'password_confirmation' => 'TidakBoleh!Baru1234',
    ])->assertRedirect(route('login'));
    expect(Hash::check('KataSandi!Baru1234', $user->refresh()->password))->toBeTrue();
})->with([
    'mahasiswa' => [UserRole::Mahasiswa],
    'dosen' => [UserRole::Dosen],
]);

it('menolak undangan dari tamu dan pengguna selain admin', function () {
    $user = pendingReplikaUser();
    $url = route('admin.users.activation', $user);

    $this->post($url)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->withRole(UserRole::Dosen)->create())->post($url)->assertForbidden();
    $this->actingAs(User::factory()->withRole(UserRole::Mahasiswa)->create())->post($url)->assertForbidden();
    Notification::assertNothingSent();
});

it('membatalkan undangan lama saat dikirim ulang dan menolak tautan yang kedaluwarsa', function () {
    $user = pendingReplikaUser();
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $this->post(route('admin.users.activation', $user))->assertRedirect();
    $this->post(route('admin.users.activation', $user))->assertRedirect();
    $urls = Notification::sent($user, AccountLinkNotification::class)->pluck('url');
    $this->post(route('logout'));

    expect($urls)->toHaveCount(2);
    $this->get($urls[0])->assertRedirect(route('login'));
    $this->get($urls[1])->assertOk();
    $this->get($urls[1].'&extra=1')->assertForbidden();
    $this->travel(25)->hours();
    $this->get($urls[1])->assertForbidden();
    expect($user->refresh()->email_verified_at)->toBeNull();
});

it('tidak mengirim undangan ke alamat yang tidak cocok atau akun yang sudah aktif', function () {
    $user = pendingReplikaUser();
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $user->email = '230631100999@student.trunojoyo.ac.id';
    $user->save();
    $this->post(route('admin.users.activation', $user))->assertSessionHasErrors('activation');

    $user->email = '230631100001@student.trunojoyo.ac.id';
    $user->account_status = AccountStatus::Active;
    $user->save();
    $this->post(route('admin.users.activation', $user))->assertSessionHasErrors('activation');
    Notification::assertNothingSent();
});
