<?php

use App\Enums\AcademicStatus;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Features;

it('menerima email admin tanpa membedakan huruf kapital', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create(['email' => 'admin@example.test']);

    $this->post(route('login.store'), [
        'login' => '  ADMIN@EXAMPLE.TEST  ',
        'password' => 'password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

it('menolak login menggunakan email mahasiswa atau dosen', function (UserRole $role) {
    $user = User::factory()->withRole($role)->create();

    if ($role === UserRole::Mahasiswa) {
        $user->studentProfile()->create(['nim' => '230631100001', 'cohort_year' => 2023]);
    } else {
        $user->lecturerProfile()->create(['nidn' => '0012345678']);
    }

    $this->post(route('login.store'), [
        'login' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('login');

    $this->assertGuest();
})->with([
    'mahasiswa' => [UserRole::Mahasiswa],
    'dosen' => [UserRole::Dosen],
]);

it('menolak NIP dan NIDN yang kehilangan angka nol di depan', function (string $identity) {
    $user = User::factory()->withRole(UserRole::Dosen)->create();
    $user->lecturerProfile()->create(['nidn' => '0012345678', 'nip' => '123456789012345678']);

    $this->post(route('login.store'), [
        'login' => $identity,
        'password' => 'password',
    ])->assertSessionHasErrors('login');

    $this->assertGuest();
})->with([
    'NIP' => ['123456789012345678'],
    'NIDN tidak lengkap' => ['12345678'],
]);

it('mengizinkan alumni yang akunnya aktif untuk masuk', function () {
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $user->studentProfile()->create([
        'nim' => '001231100001',
        'cohort_year' => 2019,
        'academic_status' => AcademicStatus::Alumni,
    ]);

    $this->post(route('login.store'), [
        'login' => '001231100001',
        'password' => 'password',
    ])->assertRedirect(route('mahasiswa.dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('memeriksa status akun dan akademik sebelum memulai 2FA', function (
    AccountStatus $account,
    AcademicStatus $academic,
) {
    $user = User::factory()->withRole(UserRole::Mahasiswa)->withTwoFactor()
        ->create(['account_status' => $account]);
    $user->studentProfile()->create([
        'nim' => '230631100001',
        'cohort_year' => 2023,
        'academic_status' => $academic,
    ]);

    $this->post(route('login.store'), [
        'login' => '230631100001',
        'password' => 'password',
    ])->assertSessionHasErrors('login')->assertSessionMissing('login.id');

    $this->assertGuest();
})->with([
    'menunggu aktivasi' => [AccountStatus::PendingActivation, AcademicStatus::Active],
    'akun nonaktif' => [AccountStatus::Inactive, AcademicStatus::Active],
    'akademik nonaktif' => [AccountStatus::Active, AcademicStatus::Inactive],
    'alumni dengan akun nonaktif' => [AccountStatus::Inactive, AcademicStatus::Alumni],
]);

it('menolak dosen nonaktif meski NIDN dan kata sandinya benar', function () {
    $user = User::factory()->withRole(UserRole::Dosen)->create(['account_status' => AccountStatus::Inactive]);
    $user->lecturerProfile()->create(['nidn' => '0012345678']);

    $this->post(route('login.store'), [
        'login' => '0012345678',
        'password' => 'password',
    ])->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('membatalkan tantangan 2FA ketika akun dinonaktifkan setelah login awal', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    $user = User::factory()->withRole(UserRole::Dosen)->withTwoFactor()->create();
    $user->lecturerProfile()->create(['nidn' => '0012345678']);

    $this->post(route('login.store'), [
        'login' => '0012345678',
        'password' => 'password',
    ])->assertRedirect(route('two-factor.login'))->assertSessionHas('login.id', $user->id);

    $user->account_status = AccountStatus::Inactive;
    $user->save();

    $this->post(route('two-factor.login.store'), [
        'recovery_code' => 'recovery-code-1',
    ])->assertRedirect(route('login'))->assertSessionMissing('login.id');

    $this->assertGuest();
});

it('mengakhiri sesi ketika status akademik berubah menjadi nonaktif', function () {
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $profile = $user->studentProfile()->create(['nim' => '230631100001', 'cohort_year' => 2023]);

    $this->actingAs($user);
    $profile->update(['academic_status' => AcademicStatus::Inactive]);

    $this->get(route('mahasiswa.dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('mengakhiri sesi akun dosen yang sudah dinonaktifkan', function () {
    $user = User::factory()->withRole(UserRole::Dosen)->create();
    $user->lecturerProfile()->create(['nidn' => '0012345678']);
    $this->actingAs($user);

    $user->account_status = AccountStatus::Inactive;
    $user->save();

    $this->get(route('dosen.dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('menolak nomor yang terdaftar pada dua peran sekaligus', function () {
    $student = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $lecturer = User::factory()->withRole(UserRole::Dosen)->create();
    $student->studentProfile()->create(['nim' => '1234567890', 'cohort_year' => 2023]);

    // Simulasikan data lama yang ditulis langsung tanpa pemeriksaan model.
    DB::table('lecturer_profiles')->insert(['user_id' => $lecturer->id, 'nidn' => '1234567890']);

    $this->post(route('login.store'), [
        'login' => '1234567890',
        'password' => 'password',
    ])->assertSessionHasErrors('login');

    $this->assertGuest();
});
