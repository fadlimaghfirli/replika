<?php

use App\Actions\Publications\ManagePublicationDraft;
use App\Actions\Publications\PublicationTransitionRules;
use App\Enums\AccountStatus;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

function transitionRulesStudent(): User
{
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $user->studentProfile()->create([
        'nim' => str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2023,
    ]);

    return $user;
}

/** @return array{User, User, Publication} */
function transitionRulesFixture(PublicationStatus $status = PublicationStatus::Draft): array
{
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $owner = transitionRulesStudent();
    $publication = app(ManagePublicationDraft::class)->create($admin, PublicationType::Article);
    // Arrange the status directly for a guard test, not a production transition.
    $publication->forceFill([
        'submitted_for' => $owner->id,
        'status' => $status,
        'submitted_at' => $status === PublicationStatus::Draft ? null : now(),
        'approved_at' => $status === PublicationStatus::Approved ? now() : null,
    ])->save();

    return [$admin, $owner, $publication];
}

dataset('publication transition matrix', function () {
    $allowed = [
        'draft:submitted',
        'revision_required:submitted',
        'submitted:under_review',
        'under_review:revision_required',
        'under_review:approved',
        'under_review:rejected',
    ];

    foreach (PublicationStatus::cases() as $from) {
        foreach (PublicationStatus::cases() as $to) {
            $key = $from->value.':'.$to->value;

            yield $key => [$from, $to, in_array($key, $allowed, true)];
        }
    }
});

it('membatasi seluruh kombinasi status sesuai spesifikasi', function (PublicationStatus $from, PublicationStatus $to, bool $allowed) {
    expect($from->canTransitionTo($to))->toBe($allowed);
})->with('publication transition matrix');

it('memeriksa transisi admin tanpa mengubah publikasi atau riwayat', function (PublicationStatus $from, PublicationStatus $to) {
    [$admin, , $publication] = transitionRulesFixture($from);
    $before = $publication->getRawOriginal();
    $logs = $publication->statusLogs()->get()->toArray();

    expect(app(PublicationTransitionRules::class)->assertAllowed($admin, $publication, $from, $to, '  Catatan pemeriksaan  '))
        ->toBe('Catatan pemeriksaan')
        ->and($publication->refresh()->getRawOriginal())->toBe($before)
        ->and($publication->statusLogs()->get()->toArray())->toBe($logs);
})->with([
    [PublicationStatus::Draft, PublicationStatus::Submitted],
    [PublicationStatus::RevisionRequired, PublicationStatus::Submitted],
    [PublicationStatus::Submitted, PublicationStatus::UnderReview],
    [PublicationStatus::UnderReview, PublicationStatus::RevisionRequired],
    [PublicationStatus::UnderReview, PublicationStatus::Approved],
    [PublicationStatus::UnderReview, PublicationStatus::Rejected],
]);

it('mengizinkan pemilik mengajukan atau mengajukan ulang', function (PublicationStatus $from) {
    [, $owner, $publication] = transitionRulesFixture($from);

    expect(app(PublicationTransitionRules::class)->assertAllowed($owner, $publication, $from, PublicationStatus::Submitted))->toBeNull();
})->with([PublicationStatus::Draft, PublicationStatus::RevisionRequired]);

it('mengizinkan dosen pemilik mengajukan publikasi', function () {
    [, , $publication] = transitionRulesFixture();
    $lecturer = User::factory()->withRole(UserRole::Dosen)->create();
    $lecturer->lecturerProfile()->create(['nidn' => str_pad((string) $lecturer->id, 10, '0', STR_PAD_LEFT)]);
    $publication->forceFill(['submitted_for' => $lecturer->id])->save();

    expect(Gate::forUser($lecturer)->allows('submit', $publication))->toBeTrue()
        ->and(app(PublicationTransitionRules::class)->assertAllowed($lecturer, $publication, PublicationStatus::Draft, PublicationStatus::Submitted))->toBeNull();
});

it('menolak pemilik yang mencoba melakukan validasi admin', function (PublicationStatus $from, PublicationStatus $to) {
    [, $owner, $publication] = transitionRulesFixture($from);

    expect(fn () => app(PublicationTransitionRules::class)->assertAllowed($owner, $publication, $from, $to, 'Catatan'))
        ->toThrow(AuthorizationException::class);
})->with([
    [PublicationStatus::Submitted, PublicationStatus::UnderReview],
    [PublicationStatus::UnderReview, PublicationStatus::RevisionRequired],
    [PublicationStatus::UnderReview, PublicationStatus::Approved],
    [PublicationStatus::UnderReview, PublicationStatus::Rejected],
]);

it('menolak pengguna lain dan co-author yang bukan pemilik', function () {
    [, , $publication] = transitionRulesFixture(PublicationStatus::RevisionRequired);
    $other = transitionRulesStudent();
    $unrelated = transitionRulesStudent();
    $publication->authors()->forceCreate([
        'user_id' => $other->id,
        'name' => $other->name,
        'author_order' => 1,
        'is_corresponding' => false,
    ]);

    expect(Gate::forUser($other)->allows('view', $publication))->toBeTrue()
        ->and(fn () => app(PublicationTransitionRules::class)->assertAllowed($other, $publication, PublicationStatus::RevisionRequired, PublicationStatus::Submitted))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(PublicationTransitionRules::class)->assertAllowed($unrelated, $publication, PublicationStatus::RevisionRequired, PublicationStatus::Submitted))
        ->toThrow(AuthorizationException::class);
});

it('membatasi submit pembuat akademik yang belum tercatat sebagai pemilik', function () {
    $owner = transitionRulesStudent();
    $publication = app(ManagePublicationDraft::class)->create($owner, PublicationType::Article);
    $publication->forceFill(['submitted_for' => null])->save();

    expect(Gate::forUser($owner)->allows('manageSubmission', $publication))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('submit', $publication))->toBeFalse();
});

it('memeriksa kembali akun aktor meskipun objek user lama masih aktif', function (string $condition) {
    [, $owner, $publication] = transitionRulesFixture();
    $fresh = User::query()->findOrFail($owner->id);
    $fresh->forceFill($condition === 'unverified'
        ? ['email_verified_at' => null]
        : ['account_status' => AccountStatus::Inactive])->save();

    expect(fn () => app(PublicationTransitionRules::class)->assertAllowed($owner, $publication, PublicationStatus::Draft, PublicationStatus::Submitted))
        ->toThrow(AuthorizationException::class);
})->with(['unverified', 'inactive']);

it('menolak admin tanpa verifikasi email', function () {
    [$admin, , $publication] = transitionRulesFixture(PublicationStatus::Submitted);
    $admin->forceFill(['email_verified_at' => null])->save();

    expect(fn () => app(PublicationTransitionRules::class)->assertAllowed($admin, $publication, PublicationStatus::Submitted, PublicationStatus::UnderReview))
        ->toThrow(AuthorizationException::class);
});

it('menolak status asal yang sudah berubah', function () {
    [$admin, , $publication] = transitionRulesFixture(PublicationStatus::RevisionRequired);

    expect(fn () => app(PublicationTransitionRules::class)->assertAllowed($admin, $publication, PublicationStatus::Draft, PublicationStatus::Submitted))
        ->toThrow(ValidationException::class, 'Status pengajuan telah berubah. Muat ulang halaman sebelum melanjutkan.');
});

it('menolak lompatan status atau status terminal', function (PublicationStatus $from, PublicationStatus $to) {
    [$admin, , $publication] = transitionRulesFixture($from);

    expect(fn () => app(PublicationTransitionRules::class)->assertAllowed($admin, $publication, $from, $to))
        ->toThrow(ValidationException::class, 'Perubahan status pengajuan tersebut tidak diizinkan.');
})->with([
    [PublicationStatus::Draft, PublicationStatus::Approved],
    [PublicationStatus::Approved, PublicationStatus::UnderReview],
    [PublicationStatus::Rejected, PublicationStatus::Submitted],
    [PublicationStatus::UnderReview, PublicationStatus::UnderReview],
]);

it('mewajibkan catatan revisi atau penolakan yang tidak hanya spasi', function (PublicationStatus $target, ?string $note) {
    [$admin, , $publication] = transitionRulesFixture(PublicationStatus::UnderReview);

    expect(fn () => app(PublicationTransitionRules::class)->assertAllowed($admin, $publication, PublicationStatus::UnderReview, $target, $note))
        ->toThrow(ValidationException::class, 'Catatan wajib diisi untuk permintaan revisi atau penolakan.');
})->with([
    [PublicationStatus::RevisionRequired, null],
    [PublicationStatus::RevisionRequired, " \t\n"],
    [PublicationStatus::Rejected, ''],
    [PublicationStatus::Rejected, "\u{00A0}\u{2003}"],
]);

it('mengizinkan catatan opsional kosong dan membatasi panjang catatan', function () {
    [$admin, , $publication] = transitionRulesFixture(PublicationStatus::UnderReview);
    $rules = app(PublicationTransitionRules::class);

    expect($rules->assertAllowed($admin, $publication, PublicationStatus::UnderReview, PublicationStatus::Approved, '  '))->toBeNull()
        ->and($rules->assertAllowed($admin, $publication, PublicationStatus::UnderReview, PublicationStatus::Approved, str_repeat('a', 5000)))->toHaveLength(5000)
        ->and(fn () => $rules->assertAllowed($admin, $publication, PublicationStatus::UnderReview, PublicationStatus::Approved, str_repeat('a', 5001)))
        ->toThrow(ValidationException::class, 'Catatan maksimal 5.000 karakter.');
});
