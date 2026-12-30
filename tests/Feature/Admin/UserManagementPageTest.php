<?php

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
});

it('menampilkan halaman pengguna kosong tanpa menghitung admin', function () {
    $this->get(route('admin.users.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/users/index')
        ->where('counts.all', 0)
        ->where('counts.aktif', 0)
        ->where('counts.menunggu_aktivasi', 0)
        ->where('counts.nonaktif', 0)
        ->where('filters.q', '')
        ->where('filters.status', '')
        ->has('users.data', 0)
        ->has('years', 0)
    );
});

it('menghitung kartu lintas status hanya untuk kelompok yang dicari dan membatasi halaman', function () {
    foreach ([AccountStatus::Active, AccountStatus::PendingActivation, AccountStatus::Inactive] as $i => $status) {
        $user = User::factory()->withRole(UserRole::Mahasiswa)->create([
            'name' => 'Mahasiswa Contoh '.$i,
            'account_status' => $status,
            'email_verified_at' => $status === AccountStatus::PendingActivation ? null : now(),
        ]);
        $user->studentProfile()->create(['nim' => '00012'.$i, 'cohort_year' => 2023]);
    }
    $other = User::factory()->withRole(UserRole::Mahasiswa)->create(['name' => 'Mahasiswa Contoh Lain']);
    $other->studentProfile()->create(['nim' => '000345', 'cohort_year' => 2024]);
    User::factory()->withRole(UserRole::Dosen)->create(['name' => 'Dosen Contoh']);

    $this->get(route('admin.users.index', [
        'role' => 'mahasiswa', 'q' => 'Contoh', 'cohort_year' => 2023, 'page' => 9, 'status' => 'menunggu_aktivasi',
    ]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/users/index')
        ->where('counts.all', 3)
        ->where('counts.aktif', 1)
        ->where('counts.menunggu_aktivasi', 1)
        ->where('counts.nonaktif', 1)
        ->where('users.total', 1)
        ->where('users.current_page', 1)
        ->where('filters.cohort_year', '2023')
        ->where('filters.status', 'menunggu_aktivasi')
        ->where('users.data.0.nim', '000121')
        ->missing('users.data.0.password')
        ->missing('users.data.0.recovery_email')
        ->has('years', 2)
    );
});

it('mempertahankan kontrak JSON terpisah dari tampilan Inertia', function () {
    $dosen = User::factory()->withRole(UserRole::Dosen)->create();
    $dosen->lecturerProfile()->create(['nidn' => '0099999999']);

    $this->getJson(route('admin.users.index', ['role' => 'dosen']))->assertOk()
        ->assertJsonPath('users.data.0.nidn', '0099999999')
        ->assertJsonPath('filters.role', 'dosen')
        ->assertJsonMissingPath('component')
        ->assertJsonMissingPath('counts');

    $this->get(route('admin.users.index', ['role' => 'dosen']))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->where('counts.all', 1)
            ->where('users.data.0.nidn', '0099999999')
        );
});
