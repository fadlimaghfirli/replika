<?php

use App\Actions\Publications\ManagePublicationAuthors;
use App\Enums\AcademicStatus;
use App\Enums\AccountStatus;
use App\Enums\PublicationStatus;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\PublicationAuthor;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

function authorshipStudent(AcademicStatus $status = AcademicStatus::Active): User
{
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $user->studentProfile()->create([
        'nim' => str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2023,
        'academic_status' => $status,
    ]);

    return $user;
}

function authorshipLecturer(): User
{
    $user = User::factory()->withRole(UserRole::Dosen)->create();
    $user->lecturerProfile()->create([
        'nidn' => str_pad((string) $user->id, 10, '0', STR_PAD_LEFT),
    ]);

    return $user;
}

it('mengizinkan draft kosong dan menolak kelengkapan kepenulisan', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = Publication::factory()->for($admin, 'creator')->create();
    $action = app(ManagePublicationAuthors::class);

    $saved = $action->save($admin, $publication->id, ['submitted_for' => null, 'authors' => []]);

    expect($saved->submitted_for)->toBeNull()
        ->and($saved->authors()->count())->toBe(0);
    expect(fn () => $action->assertComplete($saved))->toThrow(ValidationException::class);
});

it('menyimpan pemilik dan penulis internal serta eksternal dengan urutan dari server', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $student = authorshipStudent();
    $lecturer = authorshipLecturer();
    $publication = Publication::factory()->for($admin, 'creator')->create();
    $action = app(ManagePublicationAuthors::class);

    $saved = $action->save($admin, $publication->id, [
        'submitted_for' => $student->id,
        'authors' => [
            ['user_id' => $lecturer->id, 'name' => 'Nama dosen pada artikel', 'is_corresponding' => true],
            ['user_id' => $student->id, 'name' => ' Nama mahasiswa asli ', 'affiliation' => ' UTM '],
            ['name' => 'Penulis eksternal A'],
            ['user_id' => null, 'name' => 'Penulis eksternal B'],
        ],
    ]);

    expect($saved->created_by)->toBe($admin->id)
        ->and($saved->submitted_for)->toBe($student->id)
        ->and($saved->authors()->pluck('author_order')->all())->toBe([1, 2, 3, 4])
        ->and($saved->authors()->pluck('user_id')->all())->toBe([$lecturer->id, $student->id, null, null]);
    $first = $saved->authors()->firstOrFail();
    expect($first->is_corresponding)->toBeTrue();
    $student->update(['name' => 'Nama profil terbaru']);
    $snapshot = $saved->authors()->where('user_id', $student->id)->firstOrFail();
    expect($snapshot->name)->toBe('Nama mahasiswa asli')
        ->and($snapshot->affiliation)->toBe('UTM');
    $action->assertComplete($saved);
});

it('mengizinkan akun mahasiswa nonaktif sebagai catatan historis dan menghitung alumni', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $student = authorshipStudent(AcademicStatus::Alumni);
    $student->account_status = AccountStatus::Inactive;
    $student->save();
    $publication = Publication::factory()->for($admin, 'creator')->create();
    $action = app(ManagePublicationAuthors::class);
    $saved = $action->save($admin, $publication->id, [
        'submitted_for' => $student->id,
        'authors' => [['user_id' => $student->id, 'name' => $student->name]],
    ]);

    $action->assertComplete($saved);
    expect($saved->owner->is($student))->toBeTrue();
});

it('tidak meloloskan draft tanpa mahasiswa aktif atau alumni dan tanpa pemilik sebagai penulis', function (string $scenario) {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $student = authorshipStudent($scenario === 'nonaktif' ? AcademicStatus::Inactive : AcademicStatus::Active);
    $lecturer = authorshipLecturer();
    $publication = Publication::factory()->for($admin, 'creator')->create();
    $action = app(ManagePublicationAuthors::class);
    $authors = match ($scenario) {
        'pemilik absen' => [['user_id' => $student->id, 'name' => $student->name]],
        'nonaktif' => [['user_id' => $lecturer->id, 'name' => $lecturer->name], ['user_id' => $student->id, 'name' => $student->name]],
        default => [['user_id' => $lecturer->id, 'name' => $lecturer->name]],
    };

    $saved = $action->save($admin, $publication->id, ['submitted_for' => $lecturer->id, 'authors' => $authors]);
    expect(fn () => $action->assertComplete($saved))->toThrow(ValidationException::class);
})->with(['pemilik absen', 'hanya dosen', 'nonaktif']);

it('menolak input penulis atau pemilik yang tidak sah tanpa mengubah data tersimpan', function (string $scenario) {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $student = authorshipStudent();
    $withoutProfile = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $publication = Publication::factory()->for($admin, 'creator')->create();
    $action = app(ManagePublicationAuthors::class);
    $original = ['user_id' => $student->id, 'name' => $student->name];
    $action->save($admin, $publication->id, ['submitted_for' => $student->id, 'authors' => [$original]]);
    $id = $publication->authors()->firstOrFail()->id;

    $input = match ($scenario) {
        'duplikat' => ['submitted_for' => $student->id, 'authors' => [$original, ['user_id' => (string) $student->id, 'name' => 'Duplikat']]],
        'admin penulis' => ['submitted_for' => $student->id, 'authors' => [['user_id' => $admin->id, 'name' => 'Admin']]],
        'admin pemilik' => ['submitted_for' => $admin->id, 'authors' => [$original]],
        'tanpa profil' => ['submitted_for' => $student->id, 'authors' => [['user_id' => $withoutProfile->id, 'name' => 'Tanpa profil']]],
        'akun hilang' => ['submitted_for' => $student->id, 'authors' => [['user_id' => 999999, 'name' => 'Tidak ada']]],
        'nama kosong' => ['submitted_for' => $student->id, 'authors' => [['name' => '   ']]],
        'urutan kiriman' => ['submitted_for' => $student->id, 'authors' => [['name' => 'Eksternal', 'author_order' => 99]]],
        'bukan list' => ['submitted_for' => $student->id, 'authors' => [2 => $original]],
        default => ['submitted_for' => $student->id, 'authors' => array_fill(0, 101, ['name' => 'Eksternal'])],
    };

    expect(fn () => $action->save($admin, $publication->id, $input))->toThrow(ValidationException::class);
    expect($publication->refresh()->submitted_for)->toBe($student->id)
        ->and($publication->authors()->count())->toBe(1)
        ->and($publication->authors()->firstOrFail()->id)->toBe($id);
})->with(['duplikat', 'admin penulis', 'admin pemilik', 'tanpa profil', 'akun hilang', 'nama kosong', 'urutan kiriman', 'bukan list', 'batas jumlah']);

it('mengubah urutan secara atomik dan mereset persetujuan hanya jika data berubah', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $student = authorshipStudent();
    $lecturer = authorshipLecturer();
    $publication = Publication::factory()->for($admin, 'creator')->create();
    $action = app(ManagePublicationAuthors::class);
    $rows = [
        ['user_id' => $student->id, 'name' => $student->name],
        ['user_id' => $lecturer->id, 'name' => $lecturer->name],
    ];
    $input = ['submitted_for' => $student->id, 'authors' => $rows];
    $saved = $action->save($admin, $publication->id, $input);
    $saved->forceFill(['author_consent_confirmed_at' => now(), 'author_consent_confirmed_by' => $admin->id])->save();
    $ids = $saved->authors()->pluck('id')->all();

    $same = $action->save($admin, $publication->id, $input);
    expect($same->author_consent_confirmed_at)->not->toBeNull()
        ->and($same->author_consent_confirmed_by)->toBe($admin->id)
        ->and($same->authors()->pluck('id')->all())->toBe($ids);

    $changed = $action->save($admin, $publication->id, ['submitted_for' => $student->id, 'authors' => array_reverse($rows)]);
    expect($changed->authors()->pluck('user_id')->all())->toBe([$lecturer->id, $student->id])
        ->and($changed->authors()->pluck('author_order')->all())->toBe([1, 2])
        ->and($changed->author_consent_confirmed_at)->toBeNull()
        ->and($changed->author_consent_confirmed_by)->toBeNull();
    $action->assertComplete($changed);
});

it('membatalkan penggantian daftar ketika penyimpanan salah satu penulis gagal', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $student = authorshipStudent();
    $publication = Publication::factory()->for($admin, 'creator')->create();
    $action = app(ManagePublicationAuthors::class);
    $saved = $action->save($admin, $publication->id, [
        'submitted_for' => $student->id, 'authors' => [['user_id' => $student->id, 'name' => 'Nama asli']],
    ]);
    $saved->forceFill(['author_consent_confirmed_at' => now(), 'author_consent_confirmed_by' => $admin->id])->save();
    $originalId = $saved->authors()->firstOrFail()->id;

    PublicationAuthor::creating(function (PublicationAuthor $author): void {
        if ($author->name === 'Sengaja gagal') {
            throw new RuntimeException('Simulasi kegagalan penyimpanan.');
        }
    });

    expect(fn () => $action->save($admin, $publication->id, [
        'submitted_for' => $student->id,
        'authors' => [['user_id' => $student->id, 'name' => 'Nama baru'], ['name' => 'Sengaja gagal']],
    ]))->toThrow(RuntimeException::class, 'Simulasi kegagalan penyimpanan.');

    expect($publication->refresh()->author_consent_confirmed_at)->not->toBeNull()
        ->and($publication->authors()->count())->toBe(1)
        ->and($publication->authors()->firstOrFail()->id)->toBe($originalId)
        ->and($publication->authors()->firstOrFail()->name)->toBe('Nama asli');
});

it('membatasi edit pada status draft atau perlu revisi', function (PublicationStatus $status) {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = Publication::factory()->for($admin, 'creator')->create(['status' => $status]);
    $action = app(ManagePublicationAuthors::class);
    $input = ['submitted_for' => null, 'authors' => [['name' => 'Penulis eksternal']]];

    if ($status === PublicationStatus::RevisionRequired) {
        expect($action->save($admin, $publication->id, $input)->authors()->count())->toBe(1);
    } else {
        expect(fn () => $action->save($admin, $publication->id, $input))->toThrow(ValidationException::class);
        expect($publication->authors()->count())->toBe(0);
    }
})->with([PublicationStatus::RevisionRequired, PublicationStatus::Submitted, PublicationStatus::UnderReview, PublicationStatus::Approved, PublicationStatus::Rejected]);

it('mengizinkan pemilik aktif mengisi draft sendiri tetapi menolak pengalihan pemilik dan edit co-author', function () {
    $student = authorshipStudent();
    $lecturer = authorshipLecturer();
    $publication = Publication::factory()->for($student, 'creator')->create();
    $action = app(ManagePublicationAuthors::class);
    $rows = [['user_id' => $student->id, 'name' => $student->name], ['user_id' => $lecturer->id, 'name' => $lecturer->name]];
    $saved = $action->save($student, $publication->id, ['submitted_for' => null, 'authors' => $rows]);
    expect($saved->submitted_for)->toBe($student->id);
    expect(fn () => $action->save($student, $publication->id, ['submitted_for' => $lecturer->id, 'authors' => $rows]))->toThrow(HttpException::class);
    expect(fn () => $action->save($lecturer, $publication->id, ['submitted_for' => $lecturer->id, 'authors' => $rows]))->toThrow(HttpException::class);
    expect($publication->refresh()->submitted_for)->toBe($student->id);
});

it('menolak aktor dengan akun nonaktif atau email belum terverifikasi', function (string $scenario) {
    $student = authorshipStudent();
    $publication = Publication::factory()->for($student, 'creator')->create();
    if ($scenario === 'nonaktif') {
        $student->account_status = AccountStatus::Inactive;
    } else {
        $student->email_verified_at = null;
    }
    $student->save();

    expect(fn () => app(ManagePublicationAuthors::class)->save($student, $publication->id, ['submitted_for' => null, 'authors' => []]))->toThrow(HttpException::class);
})->with(['nonaktif', 'belum verifikasi']);
