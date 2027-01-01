<?php

use App\Actions\Publications\ManagePublicationDraft;
use App\Actions\Publications\UploadPublicationFile;
use App\Enums\PublicationFileCategory;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\PublicationAuthor;
use App\Models\PublicationFile;
use App\Models\PublicationStatusLog;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake(UploadPublicationFile::DISK);
});

function academicPortalUser(UserRole $role = UserRole::Mahasiswa): User
{
    $user = User::factory()->withRole($role)->create();

    if ($role === UserRole::Mahasiswa) {
        $user->studentProfile()->create([
            'nim' => str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
            'cohort_year' => 2023,
        ]);
    } else {
        $user->lecturerProfile()->create([
            'nidn' => str_pad((string) $user->id, 10, '0', STR_PAD_LEFT),
        ]);
    }

    return $user;
}

it('membuat draft untuk pengguna akademik dan langsung mengarahkan ke langkah pertama', function (UserRole $role, string $routePrefix) {
    $user = academicPortalUser($role);

    $response = $this->actingAs($user)
        ->post(route($routePrefix.'.publications.store', ['kind' => 'artikel']));

    $publication = Publication::query()->sole();

    $wizardUrl = route($routePrefix.'.publications.wizard', [
        'kind' => 'artikel',
        'publication' => $publication->id,
    ]);

    $response->assertRedirect($wizardUrl);

    $this->get($wizardUrl)
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('academic/publications/wizard')
                ->where('canChooseOwner', false)
                ->has('ownerOptions', 1)
                ->where('ownerOptions.0.id', $user->id)
        );

    expect($publication->created_by)->toBe($user->id)
        ->and($publication->submitted_for)->toBe($user->id)
        ->and($publication->status)->toBe(PublicationStatus::Draft);
})->with([
    'mahasiswa' => [UserRole::Mahasiswa, 'mahasiswa'],
    'dosen' => [UserRole::Dosen, 'dosen'],
]);

it('menampilkan draft milik sendiri dengan tiga URL aksi dan tidak membocorkan draft pengguna lain', function () {
    $student = academicPortalUser();
    $other = academicPortalUser();

    $ownDraft = app(ManagePublicationDraft::class)->create($student, PublicationType::Article);
    $otherDraft = app(ManagePublicationDraft::class)->create($other, PublicationType::Article);

    $this->actingAs($student)
        ->get(route('mahasiswa.publications.index', ['kind' => 'artikel']))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('academic/publications/index')
                ->where('tab', 'draft')
                ->has('publications.data', 1)
                ->where('publications.data.0.id', $ownDraft->id)
                ->where('publications.data.0.reference_number', $ownDraft->reference_number)
                ->where('publications.data.0.show_url', route('mahasiswa.publications.show', [
                    'kind' => 'artikel',
                    'publication' => $ownDraft->id,
                ]))
                ->where('publications.data.0.continue_url', route('mahasiswa.publications.wizard', [
                    'kind' => 'artikel',
                    'publication' => $ownDraft->id,
                ]))
                ->where('publications.data.0.delete_url', route('mahasiswa.publications.destroy', [
                    'kind' => 'artikel',
                    'publication' => $ownDraft->id,
                ]))
        );

    expect(Publication::query()->whereKey($otherDraft->id)->exists())->toBeTrue();
});

it('menyembunyikan draft yang belum dikirim dari co-author dan mengizinkan co-author membaca pengajuan terkirim', function () {
    $owner = academicPortalUser();
    $coauthor = academicPortalUser();

    $submitted = Publication::factory()->for($owner, 'creator')->create([
        'type' => PublicationType::Book,
        'title' => 'Buku bersama',
        'submitted_for' => $owner->id,
        'status' => PublicationStatus::UnderReview,
        'submitted_at' => now(),
    ]);
    PublicationAuthor::factory()->for($submitted)->internal($coauthor)->create([
        'author_order' => 2,
    ]);

    $consentPath = $submitted->id.'/author_consent/00000000-0000-4000-8000-000000000003.pdf';
    $consentBytes = '%PDF-1.4\\nBukti persetujuan\\n';
    Storage::disk(UploadPublicationFile::DISK)->put($consentPath, $consentBytes);
    PublicationFile::factory()->for($submitted)->create([
        'category' => PublicationFileCategory::AuthorConsent,
        'original_name' => 'Bukti Persetujuan.pdf',
        'path' => $consentPath,
        'mime_type' => 'application/pdf',
        'size' => strlen($consentBytes),
        'checksum' => hash('sha256', $consentBytes),
    ]);

    $draft = Publication::factory()->for($owner, 'creator')->create([
        'type' => PublicationType::Book,
        'submitted_for' => $owner->id,
        'status' => PublicationStatus::Draft,
    ]);
    PublicationAuthor::factory()->for($draft)->internal($coauthor)->create([
        'author_order' => 2,
    ]);

    $this->actingAs($coauthor)
        ->get(route('mahasiswa.publications.submitted', ['kind' => 'buku']))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('academic/publications/index')
                ->where('tab', 'list')
                ->has('publications.data', 1)
                ->where('publications.data.0.id', $submitted->id)
        );

    $this->get(route('mahasiswa.publications.show', [
        'kind' => 'buku',
        'publication' => $submitted->id,
    ]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('academic/publications/show')
        ->has('documents', 0));

    $this->get(route('mahasiswa.publications.wizard', [
        'kind' => 'buku',
        'publication' => $submitted->id,
    ]))->assertForbidden();
});

it('menampilkan detail dengan accordion, riwayat status, dan URL preview dokumen', function () {
    $student = academicPortalUser();
    $publication = Publication::factory()->for($student, 'creator')->create([
        'type' => PublicationType::Hki,
        'title' => 'Hak Cipta Aplikasi Pembelajaran',
        'submitted_for' => $student->id,
        'status' => PublicationStatus::Approved,
        'submitted_at' => now()->subDay(),
        'approved_at' => now(),
    ]);
    PublicationStatusLog::factory()->for($publication)->create([
        'actor_id' => $student->id,
        'from_status' => PublicationStatus::UnderReview,
        'to_status' => PublicationStatus::Approved,
        'note' => 'Publikasi disetujui.',
    ]);

    $filePath = $publication->id.'/certificate/00000000-0000-4000-8000-000000000001.pdf';
    $bytes = "%PDF-1.4\nPratinjau pengujian\n";
    Storage::disk(UploadPublicationFile::DISK)->put($filePath, $bytes);

    $file = PublicationFile::factory()->for($publication)->create([
        'category' => PublicationFileCategory::Certificate,
        'original_name' => 'Sertifikat HKI.pdf',
        'path' => $filePath,
        'mime_type' => 'application/pdf',
        'size' => strlen($bytes),
        'checksum' => hash('sha256', $bytes),
    ]);

    $this->actingAs($student)
        ->get(route('mahasiswa.publications.show', [
            'kind' => 'hki',
            'publication' => $publication->id,
        ]))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('academic/publications/show')
                ->where('publication.status', 'approved')
                ->where('publication.title', 'Hak Cipta Aplikasi Pembelajaran')
                ->has('history', 1)
                ->where('history.0.to', 'Disetujui')
                ->where('documents.0.preview_url', route('publications.files.preview', [
                    'publication' => $publication->id,
                    'file' => $file->id,
                ]))
                ->where('documents.0.mime_type', 'application/pdf')
        );
});

it('mengarsipkan draft secara lunak dan mempertahankan riwayat status serta identitas penghapus', function () {
    $student = academicPortalUser();
    $publication = app(ManagePublicationDraft::class)->create($student, PublicationType::Article);
    $statusLogId = $publication->statusLogs()->sole()->id;

    $this->actingAs($student)
        ->delete(route('mahasiswa.publications.destroy', [
            'kind' => 'artikel',
            'publication' => $publication->id,
        ]))
        ->assertRedirect(route('mahasiswa.publications.index', ['kind' => 'artikel']))
        ->assertSessionHasNoErrors();

    $this->assertSoftDeleted('publications', ['id' => $publication->id]);
    $this->assertDatabaseHas('publications', [
        'id' => $publication->id,
        'deleted_by' => $student->id,
    ]);
    $this->assertDatabaseHas('publication_status_logs', [
        'id' => $statusLogId,
        'publication_id' => $publication->id,
        'to_status' => PublicationStatus::Draft->value,
    ]);
});

it('menolak pengguna lain menghapus draft milik orang lain', function () {
    $owner = academicPortalUser();
    $other = academicPortalUser();
    $publication = app(ManagePublicationDraft::class)->create($owner, PublicationType::Article);

    $this->actingAs($other)
        ->delete(route('mahasiswa.publications.destroy', [
            'kind' => 'artikel',
            'publication' => $publication->id,
        ]))
        ->assertForbidden();

    $this->assertDatabaseHas('publications', ['id' => $publication->id, 'deleted_at' => null]);
});

it('menyajikan PDF privat secara inline dan tetap menolak pengguna tanpa hak akses', function () {
    $owner = academicPortalUser();
    $other = academicPortalUser();
    $publication = app(ManagePublicationDraft::class)->create($owner, PublicationType::Article);

    $path = $publication->id.'/manuscript/00000000-0000-4000-8000-000000000002.pdf';
    $bytes = "%PDF-1.4\nPreview private document\n";
    Storage::disk(UploadPublicationFile::DISK)->put($path, $bytes);

    $file = PublicationFile::factory()->for($publication)->create([
        'category' => PublicationFileCategory::Manuscript,
        'original_name' => 'Naskah Utama.pdf',
        'path' => $path,
        'mime_type' => 'application/pdf',
        'size' => strlen($bytes),
        'checksum' => hash('sha256', $bytes),
    ]);

    $url = route('publications.files.preview', [
        'publication' => $publication->id,
        'file' => $file->id,
    ]);

    $this->actingAs($owner)
        ->get($url)
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename="Naskah Utama.pdf"')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Cache-Control', 'max-age=0, no-store, private');

    $this->actingAs($other)->get($url)->assertForbidden();
});

it('mencegah dosen membuka halaman publikasi mahasiswa dan sebaliknya', function () {
    $student = academicPortalUser(UserRole::Mahasiswa);
    $lecturer = academicPortalUser(UserRole::Dosen);

    $this->actingAs($student)
        ->get(route('dosen.publications.index', ['kind' => 'artikel']))
        ->assertForbidden();

    $this->actingAs($lecturer)
        ->get(route('mahasiswa.publications.index', ['kind' => 'artikel']))
        ->assertForbidden();
});
