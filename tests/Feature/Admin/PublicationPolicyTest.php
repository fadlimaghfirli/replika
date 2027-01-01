<?php

use App\Actions\Publications\ManagePublicationAuthors;
use App\Actions\Publications\ManagePublicationConsent;
use App\Enums\AcademicStatus;
use App\Enums\AccountStatus;
use App\Enums\PublicationStatus;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\User;
use App\Policies\PublicationPolicy;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

function policyStudent(AcademicStatus $status = AcademicStatus::Active): User
{
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $user->studentProfile()->create([
        'nim' => str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2023,
        'academic_status' => $status,
    ]);

    return $user;
}

function policyLecturer(): User
{
    $user = User::factory()->withRole(UserRole::Dosen)->create();
    $user->lecturerProfile()->create(['nidn' => str_pad((string) $user->id, 10, '0', STR_PAD_LEFT)]);

    return $user;
}

/** @return array{User, User, User, User, Publication} */
function publicationPolicyFixture(): array
{
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $owner = policyStudent();
    $coAuthor = policyLecturer();
    $other = policyStudent();
    $publication = Publication::factory()->for($admin, 'creator')->create();
    $publication = app(ManagePublicationAuthors::class)->save($admin, $publication->id, [
        'submitted_for' => $owner->id,
        'authors' => [
            ['user_id' => $owner->id, 'name' => $owner->name],
            ['user_id' => $coAuthor->id, 'name' => $coAuthor->name],
            ['name' => $other->name],
        ],
    ]);

    return [$admin, $owner, $coAuthor, $other, $publication];
}

it('menemukan policy melalui Gate dan menolak tamu termasuk pada publikasi yang telah dipublikasikan', function () {
    [$admin, , , , $publication] = publicationPolicyFixture();
    expect(Gate::getPolicyFor(Publication::class))->toBeInstanceOf(PublicationPolicy::class);
    $publication->forceFill([
        'status' => PublicationStatus::Approved,
        'submitted_at' => now(),
        'approved_at' => now(),
        'published_at' => now(),
        'published_by' => $admin->id,
    ])->save();
    expect(Gate::forUser(null)->allows('viewAny', Publication::class))->toBeFalse()
        ->and(Gate::forUser(null)->allows('create', Publication::class))->toBeFalse()
        ->and(Gate::forUser(null)->allows('view', $publication))->toBeFalse()
        ->and(Gate::forUser(null)->allows('update', $publication))->toBeFalse();
});

it('membatasi akses berdasarkan hubungan pengguna dan status publikasi', function (PublicationStatus $status) {
    [$admin, $owner, $coAuthor, $other, $publication] = publicationPolicyFixture();
    $publication->forceFill([
        'status' => $status,
        'submitted_at' => $status === PublicationStatus::Draft ? null : now(),
    ])->save();
    $editable = in_array($status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired], true);

    foreach ([$admin, $owner, $coAuthor, $other] as $user) {
        expect(Gate::forUser($user)->allows('viewAny', Publication::class))->toBeTrue()
            ->and(Gate::forUser($user)->allows('create', Publication::class))->toBeTrue();
    }

    foreach ([$admin, $owner] as $user) {
        expect(Gate::forUser($user)->allows('view', $publication))->toBeTrue()
            ->and(Gate::forUser($user)->allows('update', $publication))->toBe($editable);
    }

    expect(Gate::forUser($coAuthor)->allows('view', $publication))->toBe($status !== PublicationStatus::Draft)
        ->and(Gate::forUser($coAuthor)->allows('update', $publication))->toBeFalse()
        ->and(Gate::forUser($other)->allows('view', $publication))->toBeFalse()
        ->and(Gate::forUser($other)->allows('update', $publication))->toBeFalse();
})->with(PublicationStatus::cases());

it('mengizinkan pembuat akademik melanjutkan draft sendiri yang belum memiliki pemilik', function () {
    $student = policyStudent();
    $other = policyStudent();
    $publication = Publication::factory()->for($student, 'creator')->create();
    expect(Gate::forUser($student)->allows('view', $publication))->toBeTrue()
        ->and(Gate::forUser($student)->allows('update', $publication))->toBeTrue()
        ->and(Gate::forUser($other)->allows('view', $publication))->toBeFalse();
});

it('tidak memberikan hak edit kepada pembuat akademik setelah pemilik berbeda ditentukan', function () {
    $creator = policyStudent();
    $owner = policyStudent();
    $publication = Publication::factory()->for($creator, 'creator')->create(['submitted_for' => $owner->id]);
    expect(Gate::forUser($creator)->allows('view', $publication))->toBeFalse()
        ->and(Gate::forUser($creator)->allows('update', $publication))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('view', $publication))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('update', $publication))->toBeTrue();
});

it('mencabut akses co-author yang dihapus meskipun relasi lama telah dimuat', function () {
    [$admin, $owner, $coAuthor, , $publication] = publicationPolicyFixture();
    $publication->forceFill(['status' => PublicationStatus::RevisionRequired, 'submitted_at' => now()])->save();
    $publication->load('authors');
    expect(Gate::forUser($coAuthor)->allows('view', $publication))->toBeTrue();
    app(ManagePublicationAuthors::class)->save($admin, $publication->id, [
        'submitted_for' => $owner->id,
        'authors' => [['user_id' => $owner->id, 'name' => $owner->name]],
    ]);
    expect(Gate::forUser($coAuthor)->allows('view', $publication))->toBeFalse();
});

it('menolak akses co-author pada record yang belum memiliki waktu pengajuan', function () {
    [, , $coAuthor, , $publication] = publicationPolicyFixture();
    $publication->forceFill(['status' => PublicationStatus::Submitted])->save();
    expect($publication->submitted_at)->toBeNull()
        ->and(Gate::forUser($coAuthor)->allows('view', $publication))->toBeFalse();
});

it('menolak akses pengguna akademik yang tidak memenuhi persyaratan akun atau profil', function (string $scenario) {
    [, $owner, , , $publication] = publicationPolicyFixture();
    if ($scenario === 'nonaktif') {
        $owner->account_status = AccountStatus::Inactive;
    } elseif ($scenario === 'menunggu aktivasi') {
        $owner->account_status = AccountStatus::PendingActivation;
    } elseif ($scenario === 'belum verifikasi') {
        $owner->email_verified_at = null;
    } elseif ($scenario === 'tanpa profil') {
        $owner->studentProfile()->delete();
    } else {
        $owner->studentProfile()->firstOrFail()->update(['academic_status' => AcademicStatus::Inactive]);
    }
    $owner->save();
    $owner->refresh();
    expect(Gate::forUser($owner)->allows('viewAny', Publication::class))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('create', Publication::class))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('view', $publication))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('update', $publication))->toBeFalse();
})->with(['nonaktif', 'menunggu aktivasi', 'belum verifikasi', 'tanpa profil', 'akademik nonaktif']);

it('mengizinkan alumni aktif dengan profil akademik yang sesuai', function () {
    $alumnus = policyStudent(AcademicStatus::Alumni);
    $publication = Publication::factory()->for($alumnus, 'creator')->create(['submitted_for' => $alumnus->id]);
    expect(Gate::forUser($alumnus)->allows('view', $publication))->toBeTrue()
        ->and(Gate::forUser($alumnus)->allows('update', $publication))->toBeTrue();
});

it('tidak memberikan bypass global kepada admin yang belum terverifikasi', function () {
    [$admin, , , , $publication] = publicationPolicyFixture();
    $admin->email_verified_at = null;
    $admin->save();
    expect(Gate::forUser($admin)->allows('view', $publication))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('update', $publication))->toBeFalse();
});

it('menggunakan policy yang sama pada action kepenulisan dan persetujuan dengan tetap menjaga data', function () {
    [$admin, $owner, $coAuthor, $other, $publication] = publicationPolicyFixture();
    $publication->forceFill(['status' => PublicationStatus::RevisionRequired, 'submitted_at' => now()])->save();
    $consent = app(ManagePublicationConsent::class);
    $authors = app(ManagePublicationAuthors::class);
    $confirmed = $consent->save($owner, $publication->id, true);
    $ids = $publication->authors()->pluck('id')->all();

    expect(Gate::forUser($coAuthor)->allows('view', $publication))->toBeTrue();
    foreach ([$coAuthor, $other] as $actor) {
        expect(fn () => $authors->save($actor, $publication->id, ['submitted_for' => $actor->id, 'authors' => []]))->toThrow(HttpException::class);
        expect(fn () => $consent->save($actor, $publication->id, false))->toThrow(HttpException::class);
    }

    expect($publication->refresh()->submitted_for)->toBe($owner->id)
        ->and($publication->authors()->pluck('id')->all())->toBe($ids)
        ->and($publication->author_consent_confirmed_by)->toBe($confirmed->author_consent_confirmed_by);
});
