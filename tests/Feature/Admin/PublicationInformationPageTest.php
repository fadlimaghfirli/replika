<?php

use App\Actions\Publications\ManagePublicationDraft;
use App\Enums\AcademicStatus;
use App\Enums\AccountStatus;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\FieldOfStudy;
use App\Models\Publication;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function informationPageStudent(): User
{
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $user->studentProfile()->create([
        'nim' => str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2023,
        'academic_status' => AcademicStatus::Active,
    ]);

    return $user;
}

function informationPageInput(array $overrides = []): array
{
    return array_replace([
        'title' => null,
        'abstract' => null,
        'keywords' => [],
        'publication_year' => null,
        'submitted_for' => null,
        'field_of_study_ids' => [],
        'advance' => false,
    ], $overrides);
}

it('membuka form informasi bersama ketiga jenis dan memuat data tersimpan', function (string $kind, PublicationType $type) {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = app(ManagePublicationDraft::class)->create($admin, $type);
    $publication->fill(['title' => 'Judul tersimpan', 'keywords' => ['Media, digital']])->save();
    $url = '/admin/'.$kind.'/'.$publication->id;

    $this->actingAs($admin)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('publication.can_edit', true)
        ->where('publication.wizard_url', route('admin.publications.wizard', ['kind' => $kind, 'publication' => $publication->id]))
    );
    $this->get($url.'/wizard')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/publications/wizard')
        ->where('publicationType.kind', $kind)
        ->where('publication.id', $publication->id)
        ->where('information.title', 'Judul tersimpan')
        ->where('information.keywords.0', 'Media, digital')
        ->where('information.submitted_for', null)
        ->has('ownerOptions', 0)
        ->where('currentYear', now()->year)
        ->where('saveUrl', route('admin.publications.wizard.information', ['kind' => $kind, 'publication' => $publication->id]))
    );
})->with([
    'artikel' => ['artikel', PublicationType::Article],
    'buku' => ['buku', PublicationType::Book],
    'hki' => ['hki', PublicationType::Hki],
]);

it('menampilkan calon pemilik akademik dan bidang aktif atau historis saja', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $student = informationPageStudent();
    $student->studentProfile()->update(['academic_status' => AcademicStatus::Alumni]);
    $student->forceFill(['account_status' => AccountStatus::Inactive])->save();
    $lecturer = User::factory()->withRole(UserRole::Dosen)->create();
    $lecturer->lecturerProfile()->create(['nidn' => '0123456789']);
    User::factory()->withRole(UserRole::Mahasiswa)->create();
    $active = FieldOfStudy::create(['name' => 'Aktif']);
    $historical = FieldOfStudy::create(['name' => 'Historis', 'is_active' => false]);
    FieldOfStudy::create(['name' => 'Nonaktif lain', 'is_active' => false]);
    $publication = app(ManagePublicationDraft::class)->create($admin, PublicationType::Article);
    $publication->submitted_for = $student->id;
    $publication->save();
    $publication->fieldsOfStudy()->attach($historical->id);

    $response = $this->actingAs($admin)->get('/admin/artikel/'.$publication->id.'/wizard');
    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('information.submitted_for', $student->id)
        ->where('information.field_of_study_ids', [$historical->id])
        ->has('ownerOptions', 2)
        ->has('fieldOptions', 2)
        ->missing('ownerOptions.0.email')
        ->missing('ownerOptions.0.password')
        ->missing('ownerOptions.0.recovery_email')
    );
    $props = $response->viewData('page')['props'];
    $owners = collect($props['ownerOptions'])->keyBy('id');
    expect($owners->get($student->id)['academic_status'])->toBe('Alumni')
        ->and($owners->get($student->id)['account_status'])->toBe('Nonaktif')
        ->and($owners->get($lecturer->id)['identifier'])->toBe('0123456789');
    $fields = collect($props['fieldOptions'])->keyBy('id');
    expect($fields->get($historical->id)['is_active'])->toBeFalse()
        ->and($fields->get($active->id)['is_active'])->toBeTrue();
});

it('menyimpan informasi parsial tanpa mengubah status, tipe atau progres secara paksa', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = app(ManagePublicationDraft::class)->create($admin, PublicationType::Article);
    $url = '/admin/artikel/'.$publication->id.'/wizard';
    $this->actingAs($admin)->from($url)->patch($url.'/informasi', informationPageInput([
        'title' => '  Judul sementara  ', 'type' => 'book', 'status' => 'approved', 'current_step' => 5, 'created_by' => 99999,
    ]))->assertRedirect($url)->assertSessionHasNoErrors()->assertSessionHas('publication_wizard_notice');
    $publication->refresh();
    expect($publication->title)->toBe('Judul sementara')
        ->and($publication->type)->toBe(PublicationType::Article)
        ->and($publication->status)->toBe(PublicationStatus::Draft)
        ->and($publication->created_by)->toBe($admin->id)
        ->and($publication->current_step)->toBe(1)
        ->and($publication->statusLogs()->count())->toBe(1);
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('information.title', 'Judul sementara')->where('notice', 'Informasi umum berhasil disimpan.'));
});

it('melanjutkan informasi lengkap dan membacanya kembali setelah redirect', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $owner = informationPageStudent();
    $field = FieldOfStudy::create(['name' => 'Informatika']);
    $publication = app(ManagePublicationDraft::class)->create($admin, PublicationType::Book);
    $url = '/admin/buku/'.$publication->id.'/wizard';
    $this->actingAs($admin)->from($url)->patch($url.'/informasi', informationPageInput([
        'title' => 'Buku pemrograman', 'abstract' => 'Abstrak', 'keywords' => ['Informatika', 'Media, digital'],
        'publication_year' => now()->year, 'submitted_for' => $owner->id, 'field_of_study_ids' => [$field->id], 'advance' => true,
    ]))->assertRedirect($url.'/metadata')->assertSessionHasNoErrors();
    $publication->refresh();
    expect($publication->current_step)->toBe(2)
        ->and($publication->status)->toBe(PublicationStatus::Draft)
        ->and($publication->submitted_at)->toBeNull()
        ->and($publication->fieldsOfStudy()->sole()->id)->toBe($field->id);
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('publication.current_step', 2)
        ->where('information.submitted_for', $owner->id)
        ->where('information.keywords.1', 'Media, digital')
        ->where('information.field_of_study_ids', [$field->id])
    );
});

it('menolak lanjut jika belum lengkap tanpa menyimpan perubahan', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = app(ManagePublicationDraft::class)->create($admin, PublicationType::Hki);
    $url = '/admin/hki/'.$publication->id.'/wizard';
    $this->actingAs($admin)->from($url)->patch($url.'/informasi', informationPageInput(['title' => 'HKI baru', 'advance' => true]))
        ->assertRedirect($url)->assertSessionHasErrors(['abstract', 'keywords', 'publication_year', 'submitted_for', 'field_of_study_ids']);
    expect($publication->refresh()->title)->toBeNull()->and($publication->current_step)->toBe(1);
});

it('menolak input tidak sah pada route simpan draft', function (string $attribute, mixed $value) {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = app(ManagePublicationDraft::class)->create($admin, PublicationType::Article);
    $url = '/admin/artikel/'.$publication->id.'/wizard';
    $this->actingAs($admin)->from($url)->patch($url.'/informasi', informationPageInput([$attribute => $value]))
        ->assertRedirect($url)->assertSessionHasErrors($attribute);
    expect($publication->refresh()->title)->toBeNull();
})->with([
    'judul terlalu panjang' => ['title', str_repeat('a', 501)],
    'tahun mendatang' => ['publication_year', 9999],
    'pemilik tidak ada' => ['submitted_for', 99999],
    'bidang tidak ada' => ['field_of_study_ids', [99999]],
    'advance tidak valid' => ['advance', 'invalid'],
]);

it('menolak ID publikasi dari jenis lain pada kedua route', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = app(ManagePublicationDraft::class)->create($admin, PublicationType::Book);
    $url = '/admin/artikel/'.$publication->id.'/wizard';
    $this->actingAs($admin)->get($url)->assertNotFound();
    $this->patch($url.'/informasi', informationPageInput(['title' => 'Percobaan']))->assertNotFound();
    expect($publication->refresh()->title)->toBeNull();
});

it('menolak pengguna non-admin walaupun sebagai pemilik', function (UserRole $role) {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $owner = User::factory()->withRole($role)->create();
    if ($role === UserRole::Mahasiswa) {
        $owner->studentProfile()->create(['nim' => '000000000001', 'cohort_year' => 2023]);
    } else {
        $owner->lecturerProfile()->create(['nidn' => '0123456789']);
    }
    $publication = Publication::factory()->for($admin, 'creator')->create(['submitted_for' => $owner->id, 'title' => 'Sebelum']);
    $url = '/admin/artikel/'.$publication->id.'/wizard';
    $this->actingAs($owner)->get($url)->assertForbidden();
    $this->patch($url.'/informasi', informationPageInput(['title' => 'Percobaan']))->assertForbidden();
    expect($publication->refresh()->title)->toBe('Sebelum');
})->with([UserRole::Mahasiswa, UserRole::Dosen]);

it('menolak form dan penyimpanan pada status terkunci', function (PublicationStatus $status) {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = Publication::factory()->for($admin, 'creator')->create(['status' => $status, 'title' => 'Sebelum']);
    $url = '/admin/artikel/'.$publication->id.'/wizard';
    $this->actingAs($admin)->get($url)->assertForbidden();
    $this->patch($url.'/informasi', informationPageInput(['title' => 'Percobaan']))->assertForbidden();
    expect($publication->refresh()->title)->toBe('Sebelum');
})->with([PublicationStatus::Submitted, PublicationStatus::UnderReview, PublicationStatus::Approved, PublicationStatus::Rejected]);

it('mengizinkan perubahan informasi saat perlu revisi tanpa mengubah status dan progres tertinggi', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = Publication::factory()->for($admin, 'creator')->create([
        'status' => PublicationStatus::RevisionRequired, 'current_step' => 5, 'submitted_at' => now(),
        'author_consent_confirmed_at' => now(), 'author_consent_confirmed_by' => $admin->id,
    ]);
    $url = '/admin/artikel/'.$publication->id.'/wizard';
    $this->actingAs($admin)->get($url)->assertOk();
    $this->from($url)->patch($url.'/informasi', informationPageInput(['title' => 'Judul revisi']))->assertRedirect($url)->assertSessionHasNoErrors();
    expect($publication->refresh()->title)->toBe('Judul revisi')
        ->and($publication->status)->toBe(PublicationStatus::RevisionRequired)
        ->and($publication->current_step)->toBe(5)
        ->and($publication->author_consent_confirmed_at)->toBeNull()
        ->and($publication->author_consent_confirmed_by)->toBeNull();
});

it('mengharuskan autentikasi dan verifikasi email pada kedua route wizard', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create(['email_verified_at' => null]);
    $publication = Publication::factory()->for($admin, 'creator')->create();
    $url = '/admin/artikel/'.$publication->id.'/wizard';
    $this->get($url)->assertRedirect(route('login'));
    $this->patch($url.'/informasi', informationPageInput())->assertRedirect(route('login'));
    $this->actingAs($admin)->get($url)->assertRedirect(route('verification.notice'));
    $this->patch($url.'/informasi', informationPageInput())->assertRedirect(route('verification.notice'));
});
