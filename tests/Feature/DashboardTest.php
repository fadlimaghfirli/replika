<?php

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));

    $response->assertRedirect(route('login'));
});

test('authenticated users are redirected to their role dashboard', function (
    UserRole $role,
    string $routeName,
) {
    $user = User::factory()->withRole($role)->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertRedirect(route($routeName));
})->with([
    'admin' => [UserRole::Admin, 'admin.dashboard'],
    'mahasiswa' => [UserRole::Mahasiswa, 'mahasiswa.dashboard'],
    'dosen' => [UserRole::Dosen, 'dosen.dashboard'],
]);

test('users can visit their own role dashboard', function (
    UserRole $role,
    string $routeName,
) {
    $user = User::factory()->withRole($role)->create();

    $response = $this->actingAs($user)->get(route($routeName));

    $response->assertOk();
})->with([
    'admin' => [UserRole::Admin, 'admin.dashboard'],
    'mahasiswa' => [UserRole::Mahasiswa, 'mahasiswa.dashboard'],
    'dosen' => [UserRole::Dosen, 'dosen.dashboard'],
]);

test('mahasiswa cannot access admin dashboard', function () {
    $mahasiswa = User::factory()
        ->withRole(UserRole::Mahasiswa)
        ->create();

    $this->actingAs($mahasiswa)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('dashboard admin menampilkan antrean validasi publikasi dan tren pengajuan', function () {
    $this->travelTo(now()->startOfYear()->addDays(20));

    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $student = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $lecturer = User::factory()->withRole(UserRole::Dosen)->create();

    $submitted = Publication::factory()
        ->for($student, 'creator')
        ->create([
            'type' => PublicationType::Article,
            'title' => 'Artikel menunggu validasi',
            'submitted_for' => $student->id,
            'status' => PublicationStatus::Submitted,
            'submitted_at' => now()->subHours(2),
        ]);

    $underReview = Publication::factory()
        ->for($lecturer, 'creator')
        ->book()
        ->create([
            'title' => 'Buku sedang divalidasi',
            'submitted_for' => $lecturer->id,
            'status' => PublicationStatus::UnderReview,
            'submitted_at' => now()->subHour(),
        ]);

    Publication::factory()
        ->for($student, 'creator')
        ->hki()
        ->create([
            'title' => 'Draft tidak masuk antrean',
            'submitted_for' => $student->id,
            'status' => PublicationStatus::Draft,
        ]);

    Publication::factory()
        ->for($student, 'creator')
        ->create([
            'title' => 'Artikel disetujui',
            'submitted_for' => $student->id,
            'status' => PublicationStatus::Approved,
            'submitted_at' => now()->subDays(3),
            'approved_at' => now()->subDays(1),
        ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('publicationStatistics.total', 4)
            ->where('publicationStatistics.draft', 1)
            ->where('publicationStatistics.pending_validation', 2)
            ->where('publicationStatistics.approved', 1)
            ->has('validationQueue', 2)
            ->where('validationQueue.0.id', $submitted->id)
            ->where('validationQueue.1.id', $underReview->id)
            ->where('validationQueue.0.review_url', route('admin.publications.show', [
                'kind' => 'artikel',
                'publication' => $submitted->id,
            ]).'#validasi-admin')
            ->where('publicationTrend.total_submissions', 3)
            ->where('publicationTrend.total_approved', 1)
            ->where('publicationTrend.from', now()->startOfMonth()->subMonths(11)->toDateString())
            ->where('publicationTrend.to', now()->toDateString())
            ->where('publicationTrend.granularity', 'month')
            ->has('publicationTrend.buckets', 12)
            ->where('createUrls.artikel', route('admin.publications.create', ['kind' => 'artikel']))
        );
});
