<?php

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\PublicationStatusLog;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->withoutVite();
});

function adminCorrectionStatusLog(Publication $publication, User $admin): PublicationStatusLog
{
    $log = new PublicationStatusLog;
    $log->actor_id = $admin->id;
    $log->from_status = PublicationStatus::UnderReview;
    $log->to_status = PublicationStatus::Approved;
    $log->note = 'Disetujui.';
    $publication->statusLogs()->save($log);

    return $log->refresh();
}

function adminCorrectionPublication(User $admin): Publication
{
    $publication = Publication::factory()->for($admin, 'creator')->create([
        'type' => PublicationType::Article,
        'status' => PublicationStatus::Approved,
        'submitted_at' => now()->subDay(),
        'approved_at' => now(),
    ]);

    adminCorrectionStatusLog($publication, $admin);

    return $publication->refresh();
}

it('menampilkan halaman koreksi data dan arsip dokumen hanya untuk publikasi approved', function (): void {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = adminCorrectionPublication($admin);

    $this->actingAs($admin)
        ->get(route('admin.publications.correction', ['kind' => 'artikel', 'publication' => $publication->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/publications/correction')
            ->where('publication.id', $publication->id)
            ->where('expectedLogId', $publication->statusLogs()->reorder('id', 'desc')->value('id'))
            ->has('information')
            ->has('metadata')
            ->has('authors')
            ->has('documents'));
});

it('menolak pengguna non admin membuka halaman koreksi approved', function (): void {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = adminCorrectionPublication($admin);
    $student = User::factory()->withRole(UserRole::Mahasiswa)->create();

    $this->actingAs($student)
        ->get(route('admin.publications.correction', ['kind' => 'artikel', 'publication' => $publication->id]))
        ->assertForbidden();
});

it('menolak payload koreksi yang tidak dikenal tanpa mengubah publikasi', function (): void {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = adminCorrectionPublication($admin);
    $logId = $publication->statusLogs()->reorder('id', 'desc')->value('id');

    $this->actingAs($admin)
        ->patch(route('admin.publications.correct', ['kind' => 'artikel', 'publication' => $publication->id]), [
            'expected_log_id' => $logId,
            'expected_activity_log_id' => null,
            'sections' => ['unexpected' => ['status' => 'rejected']],
            'note' => 'Koreksi data sesuai dokumen resmi.',
        ])
        ->assertSessionHasErrors('sections');

    expect($publication->refresh()->status)->toBe(PublicationStatus::Approved)
        ->and($publication->activityLogs()->count())->toBe(0);
});
