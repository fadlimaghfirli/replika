<?php

use App\Enums\AcademicStatus;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\PublicationAuthor;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

it('menampilkan ringkasan publikasi milik mahasiswa dan co-author yang sudah diajukan', function () {
    $student = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $student->studentProfile()->create([
        'nim' => '230411100001',
        'cohort_year' => 2023,
        'academic_status' => AcademicStatus::Active,
    ]);

    $otherStudent = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $otherStudent->studentProfile()->create([
        'nim' => '230411100002',
        'cohort_year' => 2023,
        'academic_status' => AcademicStatus::Active,
    ]);

    $ownDraft = Publication::factory()
        ->for($student, 'creator')
        ->create([
            'title' => 'Draft milik mahasiswa',
            'submitted_for' => $student->id,
            'status' => PublicationStatus::Draft,
            'current_step' => 3,
        ]);

    $submittedCoauthorship = Publication::factory()
        ->for($otherStudent, 'creator')
        ->create([
            'title' => 'Artikel sebagai co-author',
            'submitted_for' => $otherStudent->id,
            'status' => PublicationStatus::UnderReview,
            'submitted_at' => now(),
        ]);

    PublicationAuthor::factory()
        ->for($submittedCoauthorship)
        ->internal($student)
        ->create(['author_order' => 2]);

    $hiddenCoauthorDraft = Publication::factory()
        ->for($otherStudent, 'creator')
        ->create([
            'title' => 'Draft co-author yang belum dikirim',
            'submitted_for' => $otherStudent->id,
            'status' => PublicationStatus::Draft,
        ]);

    PublicationAuthor::factory()
        ->for($hiddenCoauthorDraft)
        ->internal($student)
        ->create(['author_order' => 2]);

    Publication::factory()
        ->for($otherStudent, 'creator')
        ->create([
            'title' => 'Publikasi pengguna lain',
            'submitted_for' => $otherStudent->id,
            'status' => PublicationStatus::Approved,
            'submitted_at' => now(),
        ]);

    $this->actingAs($student)
        ->get(route('mahasiswa.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('academic/dashboard')
            ->where('roleLabel', 'Mahasiswa')
            ->where('identity.0.label', 'NIM')
            ->where('identity.0.value', '230411100001')
            ->where('identity.1.value', '2023')
            ->where('statistics.total', 2)
            ->where('statistics.draft', 1)
            ->where('statistics.in_review', 1)
            ->where('statistics.revision_required', 0)
            ->where('statistics.approved', 0)
            ->where('statistics.rejected', 0)
            ->where('filters.status', 'all')
            ->where('dashboardUrl', route('mahasiswa.dashboard'))
            ->has('publications.data', 2)
            ->where('publications.total', 2)
            ->where('publications.data.0.title', 'Artikel sebagai co-author')
            ->where('publications.data.0.show_url', route('mahasiswa.publications.show', [
                'kind' => 'artikel',
                'publication' => $submittedCoauthorship->id,
            ]))
            ->where('publications.data.0.continue_url', null)
            ->where('publications.data.1.title', 'Draft milik mahasiswa')
            ->where('publications.data.1.continue_url', route('mahasiswa.publications.wizard.authors', [
                'kind' => 'artikel',
                'publication' => $ownDraft->id,
            ]))
            ->where('publicationFrequency.year', now()->year)
            ->has('publicationFrequency.months', 12)
            ->where('publicationFrequency.months.0.year', now()->startOfMonth()->subMonths(11)->year)
            ->where('publicationFrequency.months.0.month', now()->startOfMonth()->subMonths(11)->month)
            ->where('publicationFrequency.months.11.year', now()->year)
            ->where('publicationFrequency.months.11.month', now()->month)
            ->where('publicationFrequency.months.11.total', 1)
        );
});

it('menampilkan identitas dan ringkasan dashboard dosen', function () {
    $lecturer = User::factory()->withRole(UserRole::Dosen)->create();
    $lecturer->lecturerProfile()->create([
        'nidn' => '0012087601',
        'nip' => '198001012010011001',
    ]);

    $publication = Publication::factory()
        ->for($lecturer, 'creator')
        ->create([
            'title' => 'Buku dosen',
            'type' => PublicationType::Book,
            'submitted_for' => $lecturer->id,
            'status' => PublicationStatus::Approved,
            'submitted_at' => now(),
            'approved_at' => now(),
        ]);

    $this->actingAs($lecturer)
        ->get(route('dosen.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('academic/dashboard')
            ->where('roleLabel', 'Dosen')
            ->where('identity.0.label', 'NIDN')
            ->where('identity.0.value', '0012087601')
            ->where('identity.1.label', 'NIP')
            ->where('identity.1.value', '198001012010011001')
            ->where('statistics.total', 1)
            ->where('statistics.approved', 1)
            ->has('publications.data', 1)
            ->where('publications.data.0.id', $publication->id)
            ->where('publications.data.0.reference_number', $publication->reference_number)
            ->where('publications.data.0.type_label', 'Buku')
            ->where('publications.data.0.show_url', route('dosen.publications.show', [
                'kind' => 'buku',
                'publication' => $publication->id,
            ]))
            ->where('publicationFrequency.year', now()->year)
            ->has('publicationFrequency.months', 12)
            ->where('publicationFrequency.months.0.year', now()->startOfMonth()->subMonths(11)->year)
            ->where('publicationFrequency.months.0.month', now()->startOfMonth()->subMonths(11)->month)
            ->where('publicationFrequency.months.11.year', now()->year)
            ->where('publicationFrequency.months.11.month', now()->month)
            ->where('publicationFrequency.months.11.total', 1)
        );
});

it('mencegah mahasiswa dan dosen membuka dashboard role lain', function () {
    $student = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $lecturer = User::factory()->withRole(UserRole::Dosen)->create();

    $this->actingAs($student)
        ->get(route('dosen.dashboard'))
        ->assertForbidden();

    $this->actingAs($lecturer)
        ->get(route('mahasiswa.dashboard'))
        ->assertForbidden();
});

it('memfilter daftar dashboard berdasarkan kartu ringkasan yang dipilih', function () {
    $student = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $student->studentProfile()->create([
        'nim' => '230411100003',
        'cohort_year' => 2023,
        'academic_status' => AcademicStatus::Active,
    ]);

    $draft = Publication::factory()
        ->for($student, 'creator')
        ->create([
            'title' => 'Draft yang perlu dilanjutkan',
            'submitted_for' => $student->id,
            'status' => PublicationStatus::Draft,
        ]);

    Publication::factory()
        ->for($student, 'creator')
        ->create([
            'title' => 'Artikel yang sudah disetujui',
            'submitted_for' => $student->id,
            'status' => PublicationStatus::Approved,
            'submitted_at' => now(),
            'approved_at' => now(),
        ]);

    $this->actingAs($student)
        ->get(route('mahasiswa.dashboard').'?filter=draft')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('academic/dashboard')
            ->where('statistics.total', 2)
            ->where('statistics.draft', 1)
            ->where('filters.status', 'draft')
            ->where('publications.total', 1)
            ->has('publications.data', 1)
            ->where('publications.data.0.id', $draft->id)
        );
});

it('menolak filter dashboard yang tidak dikenal', function () {
    $student = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $student->studentProfile()->create([
        'nim' => '230411100004',
        'cohort_year' => 2023,
        'academic_status' => AcademicStatus::Active,
    ]);

    $this->actingAs($student)
        ->get(route('mahasiswa.dashboard').'?filter=semua-data')
        ->assertStatus(422);
});

it('menghitung frekuensi pengajuan dalam 12 bulan berjalan melewati pergantian tahun', function () {
    $this->travelTo(CarbonImmutable::parse('2027-01-15 12:00:00'));

    $student = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $student->studentProfile()->create([
        'nim' => '230411100005',
        'cohort_year' => 2023,
        'academic_status' => AcademicStatus::Active,
    ]);

    foreach ([
        ['title' => 'Pengajuan awal periode', 'submitted_at' => '2026-02-10 10:00:00'],
        ['title' => 'Pengajuan bulan berjalan', 'submitted_at' => '2027-01-05 10:00:00'],
        ['title' => 'Pengajuan di luar periode', 'submitted_at' => '2026-01-31 10:00:00'],
    ] as $publicationData) {
        Publication::factory()
            ->for($student, 'creator')
            ->create([
                'title' => $publicationData['title'],
                'submitted_for' => $student->id,
                'status' => PublicationStatus::UnderReview,
                'submitted_at' => $publicationData['submitted_at'],
            ]);
    }

    $this->actingAs($student)
        ->get(route('mahasiswa.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('academic/dashboard')
            ->has('publicationFrequency.months', 12)
            ->where('publicationFrequency.months.0.year', 2026)
            ->where('publicationFrequency.months.0.month', 2)
            ->where('publicationFrequency.months.0.total', 1)
            ->where('publicationFrequency.months.11.year', 2027)
            ->where('publicationFrequency.months.11.month', 1)
            ->where('publicationFrequency.months.11.total', 1)
        );
});
