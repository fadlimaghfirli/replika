<?php

use App\Enums\AcademicStatus;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

it('menyimpan akun baru tanpa mengirim undangan aktivasi', function (UserRole $role) {
    Mail::fake();
    Notification::fake();

    $user = new User;
    $user->forceFill([
        'name' => 'Pengguna Uji',
        'role' => $role,
        'email' => 'pengguna@example.test',
        'password' => Str::random(48),
    ])->save();

    $user->refresh();
    expect($user->account_status)->toBe(AccountStatus::PendingActivation)
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->isFillable('account_status'))->toBeFalse()
        ->and($user->isFillable('role'))->toBeFalse();

    Mail::assertNothingSent();
    Mail::assertNothingQueued();
    Notification::assertNothingSent();
})->with([
    'mahasiswa' => [UserRole::Mahasiswa],
    'dosen' => [UserRole::Dosen],
]);

it('memisahkan status akademik dan status akun mahasiswa', function () {
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $profile = $user->studentProfile()->create([
        'nim' => '001231100001',
        'cohort_year' => 2023,
    ]);

    expect($profile->refresh()->nim)->toBe('001231100001')
        ->and($profile->user->is($user))->toBeTrue()
        ->and($profile->academic_status)->toBe(AcademicStatus::Active)
        ->and($user->lecturerProfile)->toBeNull();

    $profile->update(['academic_status' => AcademicStatus::Alumni]);
    expect($user->refresh()->studentProfile?->academic_status)->toBe(AcademicStatus::Alumni)
        ->and($user->account_status)->toBe(AccountStatus::Active);

    $user->account_status = AccountStatus::Inactive;
    $user->save();
    expect($user->refresh()->studentProfile?->academic_status)->toBe(AcademicStatus::Alumni)
        ->and($user->account_status)->toBe(AccountStatus::Inactive);
});

it('mempertahankan angka nol di depan NIDN dan mengizinkan NIP kosong', function () {
    $user = User::factory()->withRole(UserRole::Dosen)->create();
    $profile = $user->lecturerProfile()->create(['nidn' => '0012345678']);
    $other = User::factory()->withRole(UserRole::Dosen)->create();
    $other->lecturerProfile()->create(['nidn' => '0012345679']);

    expect($user->refresh()->lecturerProfile?->nidn)->toBe('0012345678')
        ->and($profile->refresh()->nip)->toBeNull()
        ->and($profile->user->is($user))->toBeTrue()
        ->and($user->studentProfile)->toBeNull();
});

it('menolak profil dengan peran yang tidak sesuai', function () {
    $user = User::factory()->withRole(UserRole::Dosen)->create();

    expect(fn () => $user->studentProfile()->create([
        'nim' => '001231100002',
        'cohort_year' => 2023,
    ]))->toThrow(ValidationException::class);
});

it('membatasi satu profil untuk satu akun mahasiswa', function () {
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $user->studentProfile()->create(['nim' => '001231100001', 'cohort_year' => 2023]);

    expect(fn () => $user->studentProfile()->create([
        'nim' => '001231100002',
        'cohort_year' => 2023,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

it('menolak NIM yang sama pada dua akun', function () {
    $first = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $second = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $data = ['nim' => '001231100001', 'cohort_year' => 2023];
    $first->studentProfile()->create($data);

    expect(fn () => $second->studentProfile()->create($data))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('menolak NIDN atau NIP yang sudah digunakan dosen lain', function (string $nidn, string $nip) {
    $first = User::factory()->withRole(UserRole::Dosen)->create();
    $second = User::factory()->withRole(UserRole::Dosen)->create();
    $first->lecturerProfile()->create(['nidn' => '0012345678', 'nip' => '000000000000000001']);

    expect(fn () => $second->lecturerProfile()->create(['nidn' => $nidn, 'nip' => $nip]))
        ->toThrow(UniqueConstraintViolationException::class);
})->with([
    'NIDN' => ['0012345678', '000000000000000002'],
    'NIP' => ['0012345679', '000000000000000001'],
]);

it('menolak penggunaan nomor login yang sama antara mahasiswa dan dosen', function () {
    $student = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $lecturer = User::factory()->withRole(UserRole::Dosen)->create();
    $student->studentProfile()->create(['nim' => '001231100001', 'cohort_year' => 2023]);

    expect(fn () => $lecturer->lecturerProfile()->create(['nidn' => '001231100001']))
        ->toThrow(ValidationException::class);

    $lecturer->lecturerProfile()->create(['nidn' => '0012345678']);
    expect(fn () => $student->studentProfile()->firstOrFail()->update(['nim' => '0012345678']))
        ->toThrow(ValidationException::class);
});

it('membatalkan verifikasi saat email pemulihan diganti dan menyembunyikan data pribadi', function () {
    $user = User::factory()->create([
        'recovery_email' => 'lama@example.test',
        'recovery_email_verified_at' => now(),
        'whatsapp_number' => '08000000000',
    ]);

    $user->recovery_email = 'baru@example.test';
    $user->save();

    expect($user->refresh()->recovery_email_verified_at)->toBeNull()
        ->and($user->toArray())->not->toHaveKey('recovery_email')
        ->and($user->toArray())->not->toHaveKey('whatsapp_number');
});

it('mempertahankan satu admin aktif saat konfigurasi email seeder berubah', function () {
    config([
        'admin.name' => 'Admin Uji',
        'admin.email' => 'admin@example.test',
        'admin.password' => Str::random(32),
    ]);
    $this->seed(AdminSeeder::class);
    $admin = User::query()->where('role', UserRole::Admin->value)->sole();
    expect($admin->account_status)->toBe(AccountStatus::Active);

    config(['admin.email' => 'kedua@example.test']);
    expect(fn () => (new AdminSeeder)->run())->toThrow(RuntimeException::class);

    $this->assertDatabaseCount('users', 1);
    expect($admin->refresh()->email)->toBe('admin@example.test');
});

it('menolak admin kedua pada tingkat database', function () {
    User::factory()->withRole(UserRole::Admin)->create();

    expect(fn () => User::factory()->withRole(UserRole::Admin)->create())
        ->toThrow(UniqueConstraintViolationException::class);
});

it('mencegah penonaktifan, perubahan peran, dan penghapusan admin melalui model', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();

    $admin->account_status = AccountStatus::Inactive;
    expect(fn () => $admin->save())->toThrow(ValidationException::class);

    $admin->refresh()->role = UserRole::Mahasiswa;
    expect(fn () => $admin->save())->toThrow(ValidationException::class);
    expect(fn () => $admin->refresh()->delete())->toThrow(ValidationException::class);

    $this->assertDatabaseHas('users', [
        'id' => $admin->id,
        'role' => 'admin',
        'account_status' => 'aktif',
    ]);
});

it('menjaga kecocokan peran saat profil sudah ada', function () {
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $user->studentProfile()->create(['nim' => '001231100001', 'cohort_year' => 2023]);

    $user->role = UserRole::Dosen;
    expect(fn () => $user->save())->toThrow(ValidationException::class);
    expect($user->refresh()->role)->toBe(UserRole::Mahasiswa);
});
