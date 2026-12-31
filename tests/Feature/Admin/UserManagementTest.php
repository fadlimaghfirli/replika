<?php

use App\Actions\Fortify\AuthenticateUser;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\AccountLinkNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

function managementStudentData(string $nim = '230631199999'): array
{
    return [
        'role' => 'mahasiswa', 'name' => 'Mahasiswa Uji', 'nim' => $nim,
        'cohort_year' => 2023, 'academic_status' => 'aktif', 'whatsapp_number' => '081234567890',
    ];
}

function managementLecturerData(): array
{
    return [
        'role' => 'dosen', 'name' => 'Dosen Uji', 'nidn' => '0099999999',
        'email' => 'DOSEN.UJI@trunojoyo.ac.id', 'nip' => '000000000000000123',
    ];
}

function managementAdmin(): User
{
    return User::factory()->withRole(UserRole::Admin)->create();
}

beforeEach(function () {
    $this->withoutVite();
    Notification::fake();
});

it('mengharuskan login dan verifikasi email admin', function () {
    $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    $admin = User::factory()->withRole(UserRole::Admin)->unverified()->create();
    $this->actingAs($admin)->post(route('admin.users.store'), managementStudentData())
        ->assertRedirect(route('verification.notice'));
    $this->assertDatabaseCount('users', 1);
});

it('menolak semua operasi manajemen oleh pengguna biasa', function (UserRole $role) {
    $user = User::factory()->withRole($role)->create();
    $this->actingAs($user);
    $this->get(route('admin.users.index'))->assertForbidden();
    $this->post(route('admin.users.store'), managementStudentData())->assertForbidden();
    $this->put(route('admin.users.update', $user), managementStudentData())->assertForbidden();
    $this->patch(route('admin.users.status', $user), ['enabled' => false])->assertForbidden();
})->with(['mahasiswa' => [UserRole::Mahasiswa], 'dosen' => [UserRole::Dosen]]);

it('tidak menyediakan pembuatan perubahan atau penonaktifan administrator', function () {
    $admin = managementAdmin();
    $this->actingAs($admin);
    $this->post(route('admin.users.store'), ['role' => 'admin'])->assertSessionHasErrors('role');
    $this->put(route('admin.users.update', $admin), managementStudentData())->assertNotFound();
    $this->patch(route('admin.users.status', $admin), ['enabled' => false])->assertNotFound();
    $this->getJson(route('admin.users.index'))->assertJsonPath('users.total', 0);
    expect($admin->refresh()->account_status)->toBe(AccountStatus::Active);
});

it('membuat profil mahasiswa dan dosen tanpa mengirim undangan', function () {
    $this->actingAs(managementAdmin());
    $this->post(route('admin.users.store'), managementStudentData())->assertSessionHasNoErrors()->assertRedirect();
    $this->post(route('admin.users.store'), managementLecturerData())->assertSessionHasNoErrors()->assertRedirect();
    $this->assertDatabaseHas('student_profiles', ['nim' => '230631199999', 'cohort_year' => 2023]);
    $this->assertDatabaseHas('lecturer_profiles', ['nidn' => '0099999999', 'nip' => '000000000000000123']);
    foreach (['230631199999@student.trunojoyo.ac.id', 'dosen.uji@trunojoyo.ac.id'] as $email) {
        $this->assertDatabaseHas('users', [
            'email' => $email, 'account_status' => 'menunggu_aktivasi', 'email_verified_at' => null,
        ]);
    }
    $this->assertDatabaseCount('account_email_links', 0);
    Notification::assertNothingSent();
});

it('menolak data yang tidak sesuai dan tidak menyimpan akun parsial', function (array $change, string $error) {
    $this->actingAs(managementAdmin())->post(route('admin.users.store'), [
        ...managementStudentData(), ...$change,
    ])->assertSessionHasErrors($error);

    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('student_profiles', 0);
})->with([
    'NIM numerik tanpa tipe teks' => [['nim' => 1234], 'nim'],
    'NIM dengan huruf' => [['nim' => '12X'], 'nim'],
    'email tidak cocok' => [['email' => '123@student.trunojoyo.ac.id'], 'email'],
    'tahun di masa depan' => [['cohort_year' => 9999], 'cohort_year'],
    'status akademik' => [['academic_status' => 'asing'], 'academic_status'],
    'nomor WhatsApp' => [['whatsapp_number' => 'ABC123'], 'whatsapp_number'],
    'pengaturan status langsung' => [['account_status' => 'aktif'], 'account_status'],
    'kata sandi dari admin' => [['password' => 'contoh'], 'password'],
    'verifikasi palsu' => [['email_verified_at' => '2026-01-01'], 'email_verified_at'],
    'atribut dosen pada mahasiswa' => [['nidn' => '123'], 'nidn'],
]);

it('membatasi domain dosen dan melarang benturan dengan email pemulihan', function () {
    $this->actingAs(managementAdmin());
    User::factory()->create(['recovery_email' => 'pribadi@trunojoyo.ac.id']);
    foreach (['uji@sub.trunojoyo.ac.id', 'uji@trunojoyo.ac.id.example.org', 'pribadi@trunojoyo.ac.id'] as $email) {
        $this->post(route('admin.users.store'), [
            ...managementLecturerData(), 'email' => $email,
        ])->assertSessionHasErrors('email');
    }
    $this->assertDatabaseCount('lecturer_profiles', 0);
});

it('menolak benturan nomor lintas peran dan duplikasi dalam kelompok yang sama', function () {
    $this->actingAs(managementAdmin());
    $this->post(route('admin.users.store'), managementStudentData())->assertSessionHasNoErrors();
    $this->post(route('admin.users.store'), managementLecturerData())->assertSessionHasNoErrors();
    $this->post(route('admin.users.store'), managementStudentData('0099999999'))->assertSessionHasErrors('nim');
    $this->post(route('admin.users.store'), managementStudentData())->assertSessionHasErrors('nim');
    $this->post(route('admin.users.store'), [
        ...managementLecturerData(), 'nidn' => '230631199999', 'email' => 'lain@trunojoyo.ac.id', 'nip' => null,
    ])->assertSessionHasErrors('nidn');
    $this->post(route('admin.users.store'), [
        ...managementLecturerData(), 'nidn' => '000110', 'email' => 'lain@trunojoyo.ac.id',
    ])->assertSessionHasErrors('nip');
    $this->assertDatabaseCount('users', 3);
});

it('menyediakan pencarian literal filter dan paginasi tanpa rahasia akun', function () {
    $this->actingAs(managementAdmin());
    User::factory()->count(11)->create();
    $this->post(route('admin.users.store'), [...managementStudentData(), 'name' => 'Uji_100%']);
    $this->post(route('admin.users.store'), managementLecturerData());
    $this->getJson(route('admin.users.index'))->assertOk()->assertJsonCount(10, 'users.data')
        ->assertJsonPath('users.total', 13);
    $this->getJson(route('admin.users.index', ['page' => 90]))->assertJsonPath('users.current_page', 2)
        ->assertJsonCount(3, 'users.data');
    $this->getJson(route('admin.users.index', ['q' => '%']))->assertJsonPath('users.total', 1)
        ->assertJsonPath('users.data.0.name', 'Uji_100%')
        ->assertJsonMissingPath('users.data.0.password')->assertJsonMissingPath('users.data.0.recovery_email');
    $this->getJson(route('admin.users.index', [
        'role' => 'mahasiswa', 'status' => 'menunggu_aktivasi', 'academic_status' => 'aktif',
        'cohort_year' => 2023, 'q' => '230631',
    ]))->assertJsonPath('users.total', 1)->assertJsonPath('users.data.0.nim', '230631199999');
    $this->getJson(route('admin.users.index', ['q' => '0099999999', 'role' => 'dosen']))
        ->assertJsonPath('users.data.0.nidn', '0099999999');
});

it('membatalkan undangan lama setelah koreksi NIM dan menjaga peran', function () {
    $this->actingAs(managementAdmin());
    $this->post(route('admin.users.store'), managementStudentData())->assertSessionHasNoErrors();
    $student = User::query()->where('role', 'mahasiswa')->sole();
    $this->post(route('admin.users.activation', $student))->assertSessionHasNoErrors();
    Notification::assertSentTo($student, AccountLinkNotification::class);
    $this->assertDatabaseCount('account_email_links', 1);

    $this->put(route('admin.users.update', $student), managementStudentData('230631100002'))
        ->assertSessionHasNoErrors();
    $this->assertDatabaseCount('account_email_links', 0);
    $this->assertDatabaseCount('student_profiles', 1);
    expect($student->refresh()->email)->toBe('230631100002@student.trunojoyo.ac.id')
        ->and($student->studentProfile?->nim)->toBe('230631100002');
    $this->put(route('admin.users.update', $student), managementLecturerData())->assertSessionHasErrors('role');
    Notification::assertCount(1);
});

it('mengizinkan pembaruan data dosen dan mengunci identitas setelah verifikasi', function () {
    $this->actingAs(managementAdmin());
    $this->post(route('admin.users.store'), managementLecturerData())->assertSessionHasNoErrors();
    $lecturer = User::query()->where('role', 'dosen')->sole();
    $lecturer->forceFill(['account_status' => AccountStatus::Active, 'email_verified_at' => now()])->save();

    $this->put(route('admin.users.update', $lecturer), [
        ...managementLecturerData(), 'name' => 'Dosen Baru', 'nip' => null,
    ])->assertSessionHasNoErrors();
    expect($lecturer->refresh()->name)->toBe('Dosen Baru')->and($lecturer->lecturerProfile?->nip)->toBeNull();
    $this->put(route('admin.users.update', $lecturer), [
        ...managementLecturerData(), 'email' => 'beda@trunojoyo.ac.id',
    ])->assertSessionHasErrors('email');
    $this->put(route('admin.users.update', $lecturer), [
        ...managementLecturerData(), 'nidn' => '000001',
    ])->assertSessionHasErrors('nidn');
});

it('menonaktifkan tanpa menghapus lalu mengembalikan ke status menunggu jika belum verifikasi', function () {
    $this->actingAs(managementAdmin());
    $this->post(route('admin.users.store'), managementLecturerData())->assertSessionHasNoErrors();
    $lecturer = User::query()->where('role', 'dosen')->sole();
    $this->post(route('admin.users.activation', $lecturer))->assertSessionHasNoErrors();
    $this->patch(route('admin.users.status', $lecturer), ['enabled' => false])->assertSessionHasNoErrors();
    expect($lecturer->refresh()->account_status)->toBe(AccountStatus::Inactive);
    $this->assertDatabaseCount('account_email_links', 0);
    $this->assertDatabaseCount('lecturer_profiles', 1);

    $this->patch(route('admin.users.status', $lecturer), ['enabled' => true])->assertSessionHasNoErrors();
    expect($lecturer->refresh()->account_status)->toBe(AccountStatus::PendingActivation);
    $this->delete('/admin/pengguna/'.$lecturer->id)->assertStatus(405);
});

it('mencabut akses dan token lalu memulihkan akses alumni terverifikasi secara eksplisit', function () {
    $this->actingAs(managementAdmin());
    $this->post(route('admin.users.store'), managementStudentData())->assertSessionHasNoErrors();
    $student = User::query()->where('role', 'mahasiswa')->sole();
    $student->forceFill(['account_status' => AccountStatus::Active, 'email_verified_at' => now()])->save();
    $token = Password::createToken($student);
    $remember = $student->getRememberToken();
    $this->put(route('admin.users.update', $student), [
        ...managementStudentData(), 'academic_status' => 'nonaktif',
    ])->assertSessionHasNoErrors();

    expect($student->refresh()->account_status)->toBe(AccountStatus::Inactive)
        ->and(Password::tokenExists($student, $token))->toBeFalse()
        ->and($student->getRememberToken())->not->toBe($remember)
        ->and(app(AuthenticateUser::class)->allowsAccess($student))->toBeFalse();
    $this->patch(route('admin.users.status', $student), ['enabled' => true])->assertSessionHasErrors('enabled');
    $this->put(route('admin.users.update', $student), [
        ...managementStudentData(), 'academic_status' => 'alumni',
    ])->assertSessionHasNoErrors();
    expect($student->refresh()->account_status)->toBe(AccountStatus::Inactive);
    $this->patch(route('admin.users.status', $student), ['enabled' => true])->assertSessionHasNoErrors();
    expect($student->refresh()->account_status)->toBe(AccountStatus::Active)
        ->and(app(AuthenticateUser::class)->allowsAccess($student))->toBeTrue();
    $this->assertDatabaseHas('student_profiles', ['user_id' => $student->id, 'academic_status' => 'alumni']);
});
