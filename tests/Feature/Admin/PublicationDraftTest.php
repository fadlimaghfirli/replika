<?php

use App\Actions\Publications\ManagePublicationDraft;
use App\Enums\AccountStatus;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\FieldOfStudy;
use App\Models\PublicationStatusLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

function draftAdmin(): User
{
    return User::factory()->withRole(UserRole::Admin)->create();
}

function draftStudent(): User
{
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $user->studentProfile()->create([
        'nim' => str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2023,
    ]);

    return $user;
}

function draftInformation(array $overrides = []): array
{
    return array_replace([
        'title' => null,
        'abstract' => null,
        'keywords' => null,
        'publication_year' => null,
        'submitted_for' => null,
        'field_of_study_ids' => [],
    ], $overrides);
}

it('membuat draft dan satu riwayat awal secara atomik untuk setiap jenis', function (PublicationType $type) {
    $admin = draftAdmin();
    $publication = app(ManagePublicationDraft::class)->create($admin, $type);
    $log = $publication->statusLogs()->sole();

    expect($publication->type)->toBe($type)
        ->and($publication->status)->toBe(PublicationStatus::Draft)
        ->and($publication->current_step)->toBe(1)
        ->and($publication->created_by)->toBe($admin->id)
        ->and($publication->submitted_for)->toBeNull()
        ->and($publication->title)->toBeNull()
        ->and($publication->submitted_at)->toBeNull()
        ->and($log->actor_id)->toBe($admin->id)
        ->and($log->from_status)->toBeNull()
        ->and($log->to_status)->toBe(PublicationStatus::Draft)
        ->and($log->created_at)->not->toBeNull();
})->with(PublicationType::cases());

it('menetapkan pembuat akademik sebagai pemilik draft sendiri', function () {
    $student = draftStudent();
    $publication = app(ManagePublicationDraft::class)->create($student, PublicationType::Book);
    expect($publication->created_by)->toBe($student->id)
        ->and($publication->submitted_for)->toBe($student->id);
});

it('menolak pembuatan oleh akun yang tidak memenuhi syarat', function (string $condition) {
    $student = draftStudent();
    match ($condition) {
        'nonaktif' => $student->forceFill(['account_status' => AccountStatus::Inactive])->save(),
        'belum terverifikasi' => $student->forceFill(['email_verified_at' => null])->save(),
        'tanpa profil' => $student->studentProfile()->delete(),
    };

    expect(fn () => app(ManagePublicationDraft::class)->create($student, PublicationType::Article))
        ->toThrow(AuthorizationException::class);
    $this->assertDatabaseCount('publications', 0);
    $this->assertDatabaseCount('publication_status_logs', 0);
})->with(['nonaktif', 'belum terverifikasi', 'tanpa profil']);

it('membatalkan pembuatan apabila pencatatan log gagal', function () {
    $admin = draftAdmin();
    Event::listen('eloquent.creating: '.PublicationStatusLog::class, function (): void {
        throw new RuntimeException('Simulasi kegagalan audit.');
    });

    expect(fn () => app(ManagePublicationDraft::class)->create($admin, PublicationType::Hki))
        ->toThrow(RuntimeException::class, 'Simulasi kegagalan audit.');
    $this->assertDatabaseCount('publications', 0);
    $this->assertDatabaseCount('publication_status_logs', 0);
});

it('menyimpan informasi yang belum lengkap tanpa menambah log atau mengubah status', function () {
    $admin = draftAdmin();
    $action = app(ManagePublicationDraft::class);
    $publication = $action->create($admin, PublicationType::Article);
    $result = $action->saveInformation($admin, $publication->id, draftInformation(['title' => '  Judul sementara  ']));

    expect($result->title)->toBe('Judul sementara')
        ->and($result->abstract)->toBeNull()
        ->and($result->current_step)->toBe(1)
        ->and($result->status)->toBe(PublicationStatus::Draft)
        ->and($result->statusLogs()->count())->toBe(1);
});

it('melanjutkan informasi lengkap ke langkah dua dan mempertahankan progres saat kembali', function () {
    $admin = draftAdmin();
    $owner = draftStudent();
    $field = FieldOfStudy::create(['name' => 'Informatika']);
    $action = app(ManagePublicationDraft::class);
    $publication = $action->create($admin, PublicationType::Article);
    $data = draftInformation([
        'title' => 'Judul penelitian', 'abstract' => 'Abstrak penelitian', 'keywords' => ['  informatika  '],
        'publication_year' => (string) now()->year, 'submitted_for' => $owner->id,
        'field_of_study_ids' => [$field->id],
    ]);
    $result = $action->saveInformation($admin, $publication->id, $data, true);
    expect($result->current_step)->toBe(2)
        ->and($result->status)->toBe(PublicationStatus::Draft)
        ->and($result->submitted_for)->toBe($owner->id)
        ->and($result->keywords)->toBe(['informatika'])
        ->and($result->fieldsOfStudy()->sole()->id)->toBe($field->id);
    DB::transaction(fn () => $action->assertInformationComplete($result));

    $result->current_step = 4;
    $result->save();
    $result = $action->saveInformation($admin, $publication->id, $data, true);
    expect($result->current_step)->toBe(4)
        ->and($result->statusLogs()->count())->toBe(1);
});

it('menolak lanjut bila informasi tidak lengkap dan tidak menyimpan perubahan parsial', function () {
    $admin = draftAdmin();
    $action = app(ManagePublicationDraft::class);
    $publication = $action->create($admin, PublicationType::Article);
    expect(fn () => $action->saveInformation($admin, $publication->id, draftInformation(['title' => 'Judul']), true))
        ->toThrow(ValidationException::class);
    expect($publication->refresh()->title)->toBeNull()
        ->and($publication->current_step)->toBe(1);
    expect(fn () => DB::transaction(fn () => $action->assertInformationComplete($publication)))
        ->toThrow(ValidationException::class);
});

it('menolak nilai informasi yang tidak sah meskipun hanya menyimpan draft', function (array $overrides) {
    $admin = draftAdmin();
    $action = app(ManagePublicationDraft::class);
    $publication = $action->create($admin, PublicationType::Article);
    expect(fn () => $action->saveInformation($admin, $publication->id, draftInformation($overrides)))
        ->toThrow(ValidationException::class);
    expect($publication->refresh()->title)->toBeNull();
})->with([
    'judul terlalu panjang' => [['title' => str_repeat('x', 501)]],
    'abstrak terlalu panjang' => [['abstract' => str_repeat('x', 10001)]],
    'kata kunci kosong' => [['keywords' => ['   ']]],
    'kata kunci terlalu banyak' => [['keywords' => array_fill(0, 11, 'kata')]],
    'tahun tidak valid' => [['publication_year' => 0]],
    'tahun mendatang' => [['publication_year' => 65535]],
    'bidang ganda' => [['field_of_study_ids' => [1, '1']]],
    'bidang tidak ditemukan' => [['field_of_study_ids' => [999999]]],
    'pemilik tidak ditemukan' => [['submitted_for' => 999999]],
]);

it('menolak payload langkah yang tidak lengkap untuk menghindari pengosongan diam-diam', function () {
    $admin = draftAdmin();
    $action = app(ManagePublicationDraft::class);
    $publication = $action->create($admin, PublicationType::Book);
    expect(fn () => $action->saveInformation($admin, $publication->id, ['title' => 'Judul saja']))
        ->toThrow(ValidationException::class);
});

it('menolak admin atau akun tanpa profil sebagai pemilik', function () {
    $admin = draftAdmin();
    $withoutProfile = User::factory()->create();
    $action = app(ManagePublicationDraft::class);
    $publication = $action->create($admin, PublicationType::Article);
    foreach ([$admin, $withoutProfile] as $owner) {
        expect(fn () => $action->saveInformation($admin, $publication->id, draftInformation(['submitted_for' => $owner->id])))
            ->toThrow(ValidationException::class);
    }
});

it('mempertahankan bidang historis nonaktif tetapi menolak penambahan baru dan lanjut tanpa bidang aktif', function () {
    $admin = draftAdmin();
    $owner = draftStudent();
    $historical = FieldOfStudy::create(['name' => 'Historis']);
    $inactive = FieldOfStudy::create(['name' => 'Nonaktif', 'is_active' => false]);
    $active = FieldOfStudy::create(['name' => 'Aktif']);
    $action = app(ManagePublicationDraft::class);
    $publication = $action->create($admin, PublicationType::Book);
    $data = draftInformation([
        'title' => 'Buku', 'abstract' => 'Deskripsi', 'keywords' => ['buku'], 'publication_year' => 2024,
        'submitted_for' => $owner->id, 'field_of_study_ids' => [$historical->id],
    ]);
    $action->saveInformation($admin, $publication->id, $data);
    $historical->update(['is_active' => false]);
    $result = $action->saveInformation($admin, $publication->id, $data);
    expect($result->fieldsOfStudy()->sole()->id)->toBe($historical->id);
    expect(fn () => $action->saveInformation($admin, $publication->id, $data, true))->toThrow(ValidationException::class);
    expect(fn () => $action->saveInformation($admin, $publication->id, array_replace($data, ['field_of_study_ids' => [$inactive->id]])))
        ->toThrow(ValidationException::class);
    $result = $action->saveInformation($admin, $publication->id, array_replace($data, ['field_of_study_ids' => [$active->id, $historical->id]]), true);
    expect($result->current_step)->toBe(2)->and($result->fieldsOfStudy()->count())->toBe(2);
});

it('mempertahankan konfirmasi saat data sama dan mereset saat data atau bidang berubah', function () {
    $admin = draftAdmin();
    $first = FieldOfStudy::create(['name' => 'Pertama']);
    $second = FieldOfStudy::create(['name' => 'Kedua']);
    $third = FieldOfStudy::create(['name' => 'Ketiga']);
    $action = app(ManagePublicationDraft::class);
    $publication = $action->create($admin, PublicationType::Hki);
    $data = draftInformation(['title' => 'Judul', 'field_of_study_ids' => [$first->id, $second->id]]);
    $action->saveInformation($admin, $publication->id, $data);
    $publication->refresh()->forceFill(['author_consent_confirmed_at' => now(), 'author_consent_confirmed_by' => $admin->id])->save();
    $result = $action->saveInformation($admin, $publication->id, array_replace($data, ['title' => ' Judul ', 'field_of_study_ids' => [$second->id, $first->id]]));
    expect($result->author_consent_confirmed_by)->toBe($admin->id);
    $result = $action->saveInformation($admin, $publication->id, array_replace($data, ['title' => 'Judul baru']));
    expect($result->author_consent_confirmed_at)->toBeNull()->and($result->author_consent_confirmed_by)->toBeNull();
    $result->forceFill(['author_consent_confirmed_at' => now(), 'author_consent_confirmed_by' => $admin->id])->save();
    $result = $action->saveInformation($admin, $publication->id, array_replace($data, ['title' => 'Judul baru', 'field_of_study_ids' => [$third->id]]));
    expect($result->author_consent_confirmed_at)->toBeNull()->and($result->fieldsOfStudy()->sole()->id)->toBe($third->id);
});

it('mengabaikan atribut sistem yang tidak termasuk payload informasi umum', function () {
    $admin = draftAdmin();
    $action = app(ManagePublicationDraft::class);
    $publication = $action->create($admin, PublicationType::Article);
    $result = $action->saveInformation($admin, $publication->id, draftInformation([
        'type' => 'book', 'status' => 'approved', 'current_step' => 5, 'created_by' => 999999, 'published_at' => now(),
    ]));
    expect($result->type)->toBe(PublicationType::Article)
        ->and($result->status)->toBe(PublicationStatus::Draft)
        ->and($result->current_step)->toBe(1)
        ->and($result->created_by)->toBe($admin->id)
        ->and($result->published_at)->toBeNull();
});

it('menolak pengguna lain dan mencegah pemilik akademik mengalihkan pengajuan', function () {
    $owner = draftStudent();
    $other = draftStudent();
    $action = app(ManagePublicationDraft::class);
    $publication = $action->create($owner, PublicationType::Article);
    expect(fn () => $action->saveInformation($other, $publication->id, draftInformation()))->toThrow(HttpException::class);
    expect(fn () => $action->saveInformation($owner, $publication->id, draftInformation(['submitted_for' => $other->id])))->toThrow(HttpException::class);
    $result = $action->saveInformation($owner, $publication->id, draftInformation(['title' => 'Draft sendiri']));
    expect($result->submitted_for)->toBe($owner->id);
});

it('menolak penyimpanan biasa pada status yang terkunci', function (PublicationStatus $status) {
    $admin = draftAdmin();
    $action = app(ManagePublicationDraft::class);
    $publication = $action->create($admin, PublicationType::Article);
    $publication->forceFill(['status' => $status, 'submitted_at' => now()])->save();
    expect(fn () => $action->saveInformation($admin, $publication->id, draftInformation(['title' => 'Perubahan'])))
        ->toThrow(ValidationException::class);
    expect($publication->refresh()->title)->toBeNull();
})->with([PublicationStatus::Submitted, PublicationStatus::UnderReview, PublicationStatus::Approved, PublicationStatus::Rejected]);

it('mengizinkan penyimpanan informasi pada status perlu revisi tanpa mengubah status', function () {
    $admin = draftAdmin();
    $action = app(ManagePublicationDraft::class);
    $publication = $action->create($admin, PublicationType::Article);
    $publication->forceFill(['status' => PublicationStatus::RevisionRequired, 'submitted_at' => now()])->save();
    $result = $action->saveInformation($admin, $publication->id, draftInformation(['title' => 'Judul revisi']));
    expect($result->title)->toBe('Judul revisi')->and($result->status)->toBe(PublicationStatus::RevisionRequired);
});
