<?php

use App\Actions\Publications\ManagePublicationAuthors;
use App\Actions\Publications\ManagePublicationConsent;
use App\Enums\AccountStatus;
use App\Enums\PublicationStatus;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** @return array{User, User, Publication} */
function consentFixture(bool $multiple = true): array
{
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $student = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $student->studentProfile()->create([
        'nim' => str_pad((string) $student->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2023,
    ]);
    $publication = Publication::factory()->for($admin, 'creator')->create();
    $rows = [['user_id' => $student->id, 'name' => $student->name]];
    if ($multiple) {
        $rows[] = ['name' => 'Penulis eksternal'];
    }

    $publication = app(ManagePublicationAuthors::class)->save($admin, $publication->id, [
        'submitted_for' => $student->id,
        'authors' => $rows,
    ]);

    return [$admin, $student, $publication];
}

it('mewajibkan konfirmasi untuk beberapa penulis termasuk eksternal dan mencatat aktor sebenarnya', function (string $who) {
    [$admin, $student, $publication] = consentFixture();
    $actor = $who === 'admin' ? $admin : $student;
    $action = app(ManagePublicationConsent::class);
    $this->freezeSecond();

    expect($action->isRequired($publication))->toBeTrue()
        ->and($action->hasConfirmation($publication))->toBeFalse();
    expect(fn () => $action->assertConfirmed($publication))->toThrow(ValidationException::class);

    $saved = $action->save($actor, $publication->id, true);
    expect($saved->author_consent_confirmed_at?->equalTo(now()))->toBeTrue()
        ->and($saved->author_consent_confirmed_by)->toBe($actor->id)
        ->and($saved->consentRecorder?->is($actor))->toBeTrue()
        ->and($saved->status)->toBe(PublicationStatus::Draft)
        ->and($saved->submitted_at)->toBeNull()
        ->and($action->hasConfirmation($saved))->toBeTrue();
    $action->assertConfirmed($saved);
})->with(['admin', 'pemilik']);

it('tidak mewajibkan konfirmasi co-author untuk satu penulis', function () {
    [$admin, , $publication] = consentFixture(false);
    $action = app(ManagePublicationConsent::class);
    expect($action->isRequired($publication))->toBeFalse();
    $action->assertConfirmed($publication);
    expect(fn () => $action->save($admin, $publication->id, true))->toThrow(ValidationException::class);
    expect($publication->refresh()->author_consent_confirmed_at)->toBeNull()
        ->and($publication->author_consent_confirmed_by)->toBeNull();
});

it('menolak konfirmasi ketika kepenulisan belum lengkap', function (string $scenario) {
    [$admin, $student, $publication] = consentFixture();
    app(ManagePublicationAuthors::class)->save($admin, $publication->id, match ($scenario) {
        'kosong' => ['submitted_for' => null, 'authors' => []],
        'tanpa pemilik' => ['submitted_for' => null, 'authors' => [['user_id' => $student->id, 'name' => $student->name], ['name' => 'Eksternal']]],
        default => ['submitted_for' => $student->id, 'authors' => [['name' => 'Eksternal A'], ['name' => 'Eksternal B']]],
    });
    expect(fn () => app(ManagePublicationConsent::class)->save($admin, $publication->id, true))->toThrow(ValidationException::class);
    expect($publication->refresh()->author_consent_confirmed_by)->toBeNull();
})->with(['kosong', 'tanpa pemilik', 'pemilik bukan penulis']);

it('mempertahankan aktor dan waktu pada konfirmasi ulang yang sama', function () {
    [$admin, $student, $publication] = consentFixture();
    $action = app(ManagePublicationConsent::class);
    $this->freezeSecond();
    $initial = $action->save($admin, $publication->id, true);
    $this->travel(5)->minutes();
    $saved = $action->save($student, $publication->id, true);
    expect($saved->author_consent_confirmed_by)->toBe($admin->id)
        ->and($saved->author_consent_confirmed_at?->equalTo($initial->author_consent_confirmed_at))->toBeTrue();
});

it('membatalkan konfirmasi dan dapat mencatat ulang oleh aktor lain', function () {
    [$admin, $student, $publication] = consentFixture();
    $action = app(ManagePublicationConsent::class);
    $this->freezeSecond();
    $initial = $action->save($admin, $publication->id, true);
    $this->travel(5)->minutes();
    $cleared = $action->save($student, $publication->id, false);
    expect($cleared->author_consent_confirmed_at)->toBeNull()
        ->and($cleared->author_consent_confirmed_by)->toBeNull();
    expect(fn () => $action->assertConfirmed($cleared))->toThrow(ValidationException::class);
    $again = $action->save($student, $publication->id, true);
    expect($again->author_consent_confirmed_by)->toBe($student->id)
        ->and($again->author_consent_confirmed_at?->greaterThan($initial->author_consent_confirmed_at))->toBeTrue();
});

it('mengintegrasikan pembatalan konfirmasi dengan perubahan daftar penulis atau pemilik', function (string $scenario) {
    [$admin, $student, $publication] = consentFixture();
    $action = app(ManagePublicationConsent::class);
    $action->save($admin, $publication->id, true);
    $rows = [['user_id' => $student->id, 'name' => $student->name], ['name' => 'Penulis eksternal']];
    $authors = app(ManagePublicationAuthors::class);
    $same = $authors->save($admin, $publication->id, ['submitted_for' => $student->id, 'authors' => $rows]);
    expect($action->hasConfirmation($same))->toBeTrue();

    $saved = $authors->save($admin, $publication->id, match ($scenario) {
        'urutan' => ['submitted_for' => $student->id, 'authors' => array_reverse($rows)],
        'nama' => ['submitted_for' => $student->id, 'authors' => [$rows[0], ['name' => 'Nama eksternal baru']]],
        'pemilik' => ['submitted_for' => null, 'authors' => $rows],
        default => ['submitted_for' => $student->id, 'authors' => [$rows[0]]],
    });
    expect($saved->author_consent_confirmed_at)->toBeNull()
        ->and($saved->author_consent_confirmed_by)->toBeNull();
    if ($scenario === 'hapus penulis') {
        $action->assertConfirmed($saved);
    } else {
        expect(fn () => $action->assertConfirmed($saved))->toThrow(ValidationException::class);
    }
})->with(['urutan', 'nama', 'pemilik', 'hapus penulis']);

it('membatasi konfirmasi dan pembatalan pada status yang dapat diedit', function (PublicationStatus $status) {
    [$admin, , $publication] = consentFixture();
    $publication->forceFill(['status' => $status])->save();
    $action = app(ManagePublicationConsent::class);
    if ($status === PublicationStatus::RevisionRequired) {
        expect($action->hasConfirmation($action->save($admin, $publication->id, true)))->toBeTrue();
        expect($action->hasConfirmation($action->save($admin, $publication->id, false)))->toBeFalse();
    } else {
        expect(fn () => $action->save($admin, $publication->id, true))->toThrow(ValidationException::class);
        expect(fn () => $action->save($admin, $publication->id, false))->toThrow(ValidationException::class);
        expect($publication->refresh()->author_consent_confirmed_by)->toBeNull();
    }
})->with([PublicationStatus::RevisionRequired, PublicationStatus::Submitted, PublicationStatus::UnderReview, PublicationStatus::Approved, PublicationStatus::Rejected]);

it('menolak co-author lain dan pengguna yang bukan pemilik', function (bool $coAuthor) {
    [$admin, $student, $publication] = consentFixture();
    $other = User::factory()->withRole(UserRole::Dosen)->create();
    $other->lecturerProfile()->create(['nidn' => str_pad((string) $other->id, 10, '0', STR_PAD_LEFT)]);
    if ($coAuthor) {
        app(ManagePublicationAuthors::class)->save($admin, $publication->id, [
            'submitted_for' => $student->id,
            'authors' => [['user_id' => $student->id, 'name' => $student->name], ['user_id' => $other->id, 'name' => $other->name]],
        ]);
    }
    $action = app(ManagePublicationConsent::class);
    $action->save($admin, $publication->id, true);
    expect(fn () => $action->save($other, $publication->id, true))->toThrow(HttpException::class);
    expect(fn () => $action->save($other, $publication->id, false))->toThrow(HttpException::class);
    expect($publication->refresh()->author_consent_confirmed_by)->toBe($admin->id);
})->with([true, false]);

it('memeriksa ulang keadaan akun aktor dari database', function (string $scenario) {
    [, $student, $publication] = consentFixture();
    $stale = $student->fresh();
    if ($scenario === 'nonaktif') {
        $student->account_status = AccountStatus::Inactive;
    } else {
        $student->email_verified_at = null;
    }
    $student->save();
    expect(fn () => app(ManagePublicationConsent::class)->save($stale, $publication->id, true))->toThrow(HttpException::class);
})->with(['nonaktif', 'belum verifikasi']);

it('menolak catatan persetujuan yang hanya memiliki satu dari dua atribut', function (string $missing) {
    [$admin, , $publication] = consentFixture();
    DB::table('publications')->where('id', $publication->id)->update([
        'author_consent_confirmed_at' => $missing === 'waktu' ? null : now(),
        'author_consent_confirmed_by' => $missing === 'aktor' ? null : $admin->id,
    ]);
    $action = app(ManagePublicationConsent::class);
    expect($action->hasConfirmation($publication->refresh()))->toBeFalse();
    expect(fn () => $action->assertConfirmed($publication))->toThrow(ValidationException::class);
})->with(['waktu', 'aktor']);
