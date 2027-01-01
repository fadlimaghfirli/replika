<?php

use App\Enums\PublicationActivityEvent;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\PublicationStatusLog;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function adminWorkflowStatusLog(
    Publication $publication,
    User $actor,
    ?PublicationStatus $from,
    PublicationStatus $to,
    ?string $note = null,
): PublicationStatusLog {
    $log = new PublicationStatusLog;
    $log->actor_id = $actor->id;
    $log->from_status = $from;
    $log->to_status = $to;
    $log->note = $note;
    $publication->statusLogs()->save($log);

    return $log->refresh();
}

function adminWorkflowUrl(string $kind, Publication $publication): string
{
    return route('admin.publications.show', ['kind' => $kind, 'publication' => $publication->id]);
}

it('menghubungkan endpoint validasi dengan action workflow dan mempertahankan setiap log status', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = Publication::factory()->for($admin, 'creator')->create([
        'type' => PublicationType::Article,
        'status' => PublicationStatus::Submitted,
        'submitted_at' => now(),
    ]);
    $submitted = adminWorkflowStatusLog($publication, $admin, PublicationStatus::Draft, PublicationStatus::Submitted);

    $this->actingAs($admin)->patch(route('admin.publications.validate', [
        'kind' => 'artikel',
        'publication' => $publication->id,
    ]), [
        'expected_status' => PublicationStatus::Submitted->value,
        'expected_log_id' => $submitted->id,
        'target_status' => PublicationStatus::UnderReview->value,
        'note' => null,
    ])->assertRedirect(adminWorkflowUrl('artikel', $publication));

    $underReview = $publication->refresh()->statusLogs()->reorder('id', 'desc')->firstOrFail();

    $this->patch(route('admin.publications.validate', [
        'kind' => 'artikel',
        'publication' => $publication->id,
    ]), [
        'expected_status' => PublicationStatus::UnderReview->value,
        'expected_log_id' => $underReview->id,
        'target_status' => PublicationStatus::RevisionRequired->value,
        'note' => 'Mohon perbaiki metadata penerbitan.',
    ])->assertRedirect(adminWorkflowUrl('artikel', $publication));

    expect($publication->refresh()->status)->toBe(PublicationStatus::RevisionRequired)
        ->and($publication->statusLogs()->count())->toBe(3)
        ->and($publication->statusLogs()->reorder('id', 'desc')->firstOrFail()->note)->toBe('Mohon perbaiki metadata penerbitan.');
});

it('menghubungkan publish dan unpublish katalog dengan audit aktivitas append-only', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = Publication::factory()->for($admin, 'creator')->create([
        'type' => PublicationType::Article,
        'status' => PublicationStatus::Approved,
        'approved_at' => now(),
    ]);

    $this->actingAs($admin)->post(route('admin.publications.catalog.publish', [
        'kind' => 'artikel',
        'publication' => $publication->id,
    ]), ['note' => 'Publikasi siap ditampilkan.'])->assertRedirect(adminWorkflowUrl('artikel', $publication));

    $publication->refresh();
    expect($publication->published_at)->not->toBeNull()
        ->and($publication->published_by)->toBe($admin->id)
        ->and($publication->activityLogs()->sole()->event)->toBe(PublicationActivityEvent::CatalogPublished);

    $this->get(adminWorkflowUrl('artikel', $publication))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/publications/show')
            ->where('workflow.can_unpublish', true)
            ->has('activityHistory', 1)
            ->where('activityHistory.0.event', PublicationActivityEvent::CatalogPublished->label()));

    $this->delete(route('admin.publications.catalog.unpublish', [
        'kind' => 'artikel',
        'publication' => $publication->id,
    ]), ['note' => 'Perlu pemeriksaan ulang.'])->assertRedirect(adminWorkflowUrl('artikel', $publication));

    expect($publication->refresh()->published_at)->toBeNull()
        ->and($publication->published_by)->toBeNull()
        ->and($publication->activityLogs()->count())->toBe(2)
        ->and($publication->activityLogs()->reorder('id', 'desc')->firstOrFail()->event)->toBe(PublicationActivityEvent::CatalogUnpublished);
});

it('menolak submit dari endpoint jika draft belum lengkap tanpa mengubah status atau riwayat', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = Publication::factory()->for($admin, 'creator')->create([
        'type' => PublicationType::Article,
        'status' => PublicationStatus::Draft,
    ]);
    $draftLog = adminWorkflowStatusLog($publication, $admin, null, PublicationStatus::Draft);

    $this->actingAs($admin)->post(route('admin.publications.submit', [
        'kind' => 'artikel',
        'publication' => $publication->id,
    ]), [
        'expected_status' => PublicationStatus::Draft->value,
        'expected_log_id' => $draftLog->id,
        'article_manuscript_shows_publication' => false,
    ])->assertSessionHasErrors();

    expect($publication->refresh()->status)->toBe(PublicationStatus::Draft)
        ->and($publication->statusLogs()->count())->toBe(1);
});

it('menolak publish katalog untuk publikasi yang belum disetujui', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = Publication::factory()->for($admin, 'creator')->create([
        'type' => PublicationType::Article,
        'status' => PublicationStatus::UnderReview,
    ]);

    $this->actingAs($admin)->post(route('admin.publications.catalog.publish', [
        'kind' => 'artikel',
        'publication' => $publication->id,
    ]))->assertForbidden();

    expect($publication->refresh()->published_at)->toBeNull()
        ->and($publication->activityLogs()->count())->toBe(0);
});
