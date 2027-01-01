<?php

use App\Enums\PublicationActivityEvent;
use App\Enums\PublicationStatus;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\PublicationActivityLog;
use App\Models\PublicationStatusLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** @return array{Publication, User} */
function activityLogFixture(): array
{
    $publication = Publication::factory()->create(['status' => PublicationStatus::Approved, 'approved_at' => now()]);
    $actor = User::factory()->withRole(UserRole::Admin)->create();

    return [$publication, $actor];
}

/** @param array<string, mixed>|null $changes */
function appendActivityLog(
    Publication $publication,
    User $actor,
    PublicationActivityEvent $event = PublicationActivityEvent::Correction,
    ?string $note = 'Perbaikan salah ketik.',
    ?array $changes = ['before' => ['title' => 'Judul awal'], 'after' => ['title' => 'Judul baru']],
): PublicationActivityLog {
    $log = new PublicationActivityLog;
    $log->actor_id = $actor->id;
    $log->event = $event;
    $log->note = $note;
    $log->changes = $changes;
    $publication->activityLogs()->save($log);

    return $log->refresh();
}

it('menyimpan histori aktivitas terpisah dengan relasi, event, dan diff JSON', function () {
    [$publication, $actor] = activityLogFixture();
    $approval = new PublicationStatusLog;
    $approval->actor_id = $actor->id;
    $approval->from_status = PublicationStatus::UnderReview;
    $approval->to_status = PublicationStatus::Approved;
    $approval->note = 'Persetujuan awal.';
    $publication->statusLogs()->save($approval);
    $approvedAt = $publication->approved_at?->toDateTimeString();
    $log = appendActivityLog($publication, $actor, note: '  Koreksi judul  ');

    expect($log->event)->toBe(PublicationActivityEvent::Correction)
        ->and($log->event->label())->toBe('Koreksi publikasi')
        ->and($log->note)->toBe('Koreksi judul')
        ->and($log->changes)->toBe(['before' => ['title' => 'Judul awal'], 'after' => ['title' => 'Judul baru']])
        ->and($log->created_at)->not->toBeNull()
        ->and($log->actor->is($actor))->toBeTrue()
        ->and($log->publication->is($publication))->toBeTrue()
        ->and($actor->publicationActivityLogs()->sole()->is($log))->toBeTrue()
        ->and($publication->refresh()->status)->toBe(PublicationStatus::Approved)
        ->and($publication->approved_at?->toDateTimeString())->toBe($approvedAt)
        ->and($publication->statusLogs()->pluck('id')->all())->toBe([$approval->id])
        ->and($approval->refresh()->note)->toBe('Persetujuan awal.')
        ->and(Schema::hasColumn('publication_activity_logs', 'updated_at'))->toBeFalse();
});

it('mengurutkan aktivitas berdasarkan waktu dan ID ketika waktu sama', function () {
    [$publication, $actor] = activityLogFixture();
    $this->freezeTime();
    $first = appendActivityLog($publication, $actor);
    $second = appendActivityLog($publication, $actor, PublicationActivityEvent::CatalogPublished, null, null);
    $third = appendActivityLog($publication, $actor, PublicationActivityEvent::CatalogUnpublished, null, null);

    expect($publication->activityLogs()->pluck('id')->all())->toBe([$first->id, $second->id, $third->id])
        ->and($second->changes)->toBeNull()
        ->and($third->event)->toBe(PublicationActivityEvent::CatalogUnpublished);
});

it('menolak koreksi tanpa alasan', function (?string $note) {
    [$publication, $actor] = activityLogFixture();
    expect(fn () => appendActivityLog($publication, $actor, note: $note))->toThrow(ValidationException::class);
    expect($publication->activityLogs()->count())->toBe(0);
})->with([null, '', '   ', "\u{00A0}"]);

it('menolak alasan aktivitas terlalu panjang', function () {
    [$publication, $actor] = activityLogFixture();
    expect(fn () => appendActivityLog($publication, $actor, note: str_repeat('a', 5001)))->toThrow(ValidationException::class);
    expect($publication->activityLogs()->count())->toBe(0);
});

it('menolak koreksi tanpa diff sebelum dan sesudah yang berbeda', function (?array $changes) {
    [$publication, $actor] = activityLogFixture();
    expect(fn () => appendActivityLog($publication, $actor, changes: $changes))->toThrow(ValidationException::class);
    expect($publication->activityLogs()->count())->toBe(0);
})->with([
    'null' => [null],
    'kosong' => [[]],
    'tanpa after' => [['before' => ['title' => 'Judul']]],
    'bukan array' => [['before' => 'a', 'after' => 'b']],
    'identik' => [['before' => ['title' => 'Judul'], 'after' => ['title' => 'Judul']]],
]);

it('menolak perubahan dan penghapusan riwayat aktivitas melalui model', function () {
    [$publication, $actor] = activityLogFixture();
    $log = appendActivityLog($publication, $actor);
    $log->note = 'Catatan yang dimanipulasi';

    expect(fn () => $log->save())->toThrow(ValidationException::class);
    expect($log->refresh()->note)->toBe('Perbaikan salah ketik.');
    expect(fn () => $log->delete())->toThrow(ValidationException::class);
    expect($publication->activityLogs()->count())->toBe(1);
});

it('melindungi seluruh atribut dari mass assignment dan menyembunyikan diff dari serialisasi default', function () {
    [$publication, $actor] = activityLogFixture();
    $log = appendActivityLog($publication, $actor);

    foreach (['id', 'publication_id', 'actor_id', 'event', 'note', 'changes', 'created_at'] as $attribute) {
        expect($log->isFillable($attribute))->toBeFalse();
    }

    expect(array_key_exists('changes', $log->toArray()))->toBeFalse()
        ->and($log->changes)->not->toBeNull();
});

it('membatasi event pada database', function () {
    [$publication, $actor] = activityLogFixture();
    expect(fn () => DB::table('publication_activity_logs')->insert([
        'publication_id' => $publication->id,
        'actor_id' => $actor->id,
        'event' => 'invalid',
    ]))->toThrow(QueryException::class);
});

it('mencegah penghapusan publikasi dan aktor yang dirujuk audit', function (string $table) {
    [$publication, $actor] = activityLogFixture();
    appendActivityLog($publication, $actor);
    $id = $table === 'publications' ? $publication->id : $actor->id;

    // Query builder sengaja digunakan untuk menguji FK, bukan guard model User.
    expect(fn () => DB::table($table)->where('id', $id)->delete())->toThrow(QueryException::class);
})->with(['publications', 'users']);

it('menolak foreign key aktivitas yang tidak valid', function (string $column) {
    [$publication, $actor] = activityLogFixture();
    $attributes = ['publication_id' => $publication->id, 'actor_id' => $actor->id, 'event' => 'catalog_published'];
    $attributes[$column] = 999999999;
    expect(fn () => DB::table('publication_activity_logs')->insert($attributes))->toThrow(QueryException::class);
})->with(['publication_id', 'actor_id']);

it('membatalkan aktivitas jika transaksi perubahan gagal', function () {
    [$publication, $actor] = activityLogFixture();
    expect(fn () => DB::transaction(function () use ($publication, $actor) {
        $publication->title = 'Perubahan belum commit';
        $publication->save();
        appendActivityLog($publication, $actor);
        throw new RuntimeException('Simulasi rollback');
    }))->toThrow(RuntimeException::class, 'Simulasi rollback');

    expect($publication->refresh()->title)->toBeNull()
        ->and($publication->activityLogs()->count())->toBe(0);
});

it('membatasi akses audit dan koreksi approved kepada admin terverifikasi', function () {
    [$publication, $actor] = activityLogFixture();

    $owner = User::factory()->withRole(UserRole::Mahasiswa)->create();

    $owner->studentProfile()->create([
        'nim' => str_pad((string) $owner->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2020,
    ]);

    $publication->submitted_for = $owner->id;
    $publication->save();

    expect(Gate::forUser($actor)->allows('viewActivityLogs', $publication))->toBeTrue()
        ->and(Gate::forUser($actor)->allows('correctApproved', $publication))->toBeTrue()
        ->and(Gate::forUser($actor)->allows('update', $publication))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('view', $publication))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('viewActivityLogs', $publication))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('correctApproved', $publication))->toBeFalse();

    $actor->forceFill(['email_verified_at' => null])->save();

    expect(Gate::forUser($actor)->allows('viewActivityLogs', $publication))->toBeFalse()
        ->and(Gate::forUser($actor)->allows('correctApproved', $publication))->toBeFalse();
});

it('menolak ability koreksi pada status selain approved', function (PublicationStatus $status) {
    [$publication, $actor] = activityLogFixture();
    $publication->status = $status;
    $publication->save();
    expect(Gate::forUser($actor)->allows('correctApproved', $publication))->toBeFalse();
})->with([
    PublicationStatus::Draft,
    PublicationStatus::Submitted,
    PublicationStatus::UnderReview,
    PublicationStatus::RevisionRequired,
    PublicationStatus::Rejected,
]);
