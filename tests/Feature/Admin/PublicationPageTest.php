<?php

use App\Actions\Publications\ManagePublicationDraft;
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

it('memisahkan draft berdasarkan jenis publikasi', function (string $kind, PublicationType $type) {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $draft = Publication::factory()->for($admin, 'creator')->create(['type' => $type]);
    foreach (PublicationType::cases() as $other) {
        if ($other !== $type) {
            Publication::factory()->for($admin, 'creator')->create(['type' => $other]);
        }
    }
    Publication::factory()->for($admin, 'creator')->create(['type' => $type, 'status' => PublicationStatus::Submitted]);

    $this->actingAs($admin)->get('/admin/'.$kind)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/publications/index')
        ->where('publicationType.kind', $kind)
        ->where('publicationType.label', $type->label())
        ->where('tab', 'draft')
        ->where('publications.total', 1)
        ->has('publications.data', 1)
        ->where('publications.data.0.id', $draft->id)
        ->where('publications.data.0.reference_number', $draft->reference_number)
        ->where('publications.data.0.show_url', route('admin.publications.show', [
            'kind' => $kind,
            'publication' => $draft->id,
        ]))
        ->where('publications.data.0.continue_url', route('admin.publications.wizard', [
            'kind' => $kind,
            'publication' => $draft->id,
        ]))
        ->where('publications.data.0.delete_url', route('admin.publications.destroy', [
            'kind' => $kind,
            'publication' => $draft->id,
        ]))
        ->where('publications.data.0.history_url', route('admin.publications.show', [
            'kind' => $kind,
            'publication' => $draft->id,
        ]).'#riwayat-status')
        ->where('publications.data.0.review_url', null)
        ->where('publications.data.0.can_validate', false)
        ->where('publications.data.0.owner', null)
        ->missing('publications.data.0.author_consent_confirmed_by')
        ->missing('publications.data.0.creator.email')
    );
})->with([
    'artikel' => ['artikel', PublicationType::Article],
    'buku' => ['buku', PublicationType::Book],
    'hki' => ['hki', PublicationType::Hki],
]);

it('memprioritaskan permohonan yang perlu divalidasi dan menyertakan ringkasan antrian', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    foreach (PublicationStatus::cases() as $status) {
        Publication::factory()->for($admin, 'creator')->create(['status' => $status]);
    }
    Publication::factory()->for($admin, 'creator')->book()->create(['status' => PublicationStatus::Submitted]);
    $submittedArticle = Publication::query()
        ->where('type', PublicationType::Article->value)
        ->where('status', PublicationStatus::Submitted->value)
        ->sole();

    $this->actingAs($admin)->get('/admin/artikel/daftar')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/publications/index')
        ->where('tab', 'list')
        ->where('queueSummary.total', 5)
        ->where('queueSummary.pending_review', 2)
        ->where('queueSummary.revision_required', 1)
        ->where('queueSummary.approved', 1)
        ->where('queueSummary.rejected', 1)
        ->where('publications.total', 5)
        ->where('publications.data.0.status', 'submitted')
        ->where('publications.data.0.can_validate', true)
        ->where('publications.data.0.review_url', route('admin.publications.show', [
            'kind' => 'artikel',
            'publication' => $submittedArticle->id,
        ]).'#validasi-admin')
        ->where('publications.data.0.history_url', route('admin.publications.show', [
            'kind' => 'artikel',
            'publication' => $submittedArticle->id,
        ]).'#riwayat-status')
        ->where('publications.data.0.delete_url', null)
        ->where('publications.data.1.status', 'under_review')
        ->where('publications.data.2.status', 'revision_required')
        ->where('publications.data.3.status', 'approved')
        ->where('publications.data.4.status', 'rejected')
    );
});

it('mencari judul dan memaginasi hasil dengan urutan stabil', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $this->freezeSecond();
    $drafts = Publication::factory()->for($admin, 'creator')->count(16)->create(['title' => 'Media Informatika']);
    Publication::factory()->for($admin, 'creator')->create(['title' => 'Topik lain']);
    Publication::factory()->for($admin, 'creator')->book()->create(['title' => 'Media Informatika']);

    $this->actingAs($admin)->get('/admin/artikel?q=Informatika')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('filters.q', 'Informatika')
        ->where('publications.total', 16)
        ->where('publications.last_page', 2)
        ->has('publications.data', 15)
        ->where('publications.data.0.id', $drafts->last()->id)
    );
    $this->get('/admin/artikel?q=Informatika&page=2')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('publications.current_page', 2)
        ->has('publications.data', 1)
        ->where('publications.data.0.id', $drafts->first()->id)
    );
});

it('menampilkan kondisi kosong tanpa membuat draft saat membuka permohonan baru', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $this->actingAs($admin)->get('/admin/artikel')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('publications.total', 0)->has('publications.data', 0)
    );
    $this->get('/admin/artikel/baru')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/publications/create')
        ->where('publicationType.kind', 'artikel')
    );
    $this->assertDatabaseCount('publications', 0);
    $this->assertDatabaseCount('publication_status_logs', 0);
});

it('membuat draft via POST dengan tipe dan aktor dari server', function (string $kind, PublicationType $type) {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $response = $this->actingAs($admin)->post('/admin/'.$kind.'/baru', [
        'type' => 'invalid', 'status' => 'approved', 'created_by' => 99999, 'current_step' => 5,
    ]);
    $publication = Publication::query()->sole();
    expect($publication->type)->toBe($type)
        ->and($publication->status)->toBe(PublicationStatus::Draft)
        ->and($publication->created_by)->toBe($admin->id)
        ->and($publication->current_step)->toBe(1);
    $response->assertRedirect(route('admin.publications.show', ['kind' => $kind, 'publication' => $publication->id]));
    $this->assertDatabaseCount('publication_status_logs', 1);
    $this->get('/admin/'.$kind.'/'.$publication->id)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/publications/show')
        ->where('publication.id', $publication->id)
        ->where('publication.can_edit', true)
        ->where('history.0.from', null)
        ->where('history.0.to', 'Draft')
        ->where('history.0.actor', $admin->name)
        ->where('history.0.note', 'Draft pengajuan dibuat.')
    );
})->with([
    'artikel' => ['artikel', PublicationType::Article],
    'buku' => ['buku', PublicationType::Book],
    'hki' => ['hki', PublicationType::Hki],
]);

it('mengarsipkan draft Admin melalui aksi hapus dan mempertahankan aktor penghapus', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = app(ManagePublicationDraft::class)->create($admin, PublicationType::Book);

    $this->actingAs($admin)
        ->get('/admin/buku')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('publications.data.0.reference_number', $publication->reference_number)
            ->where('publications.data.0.show_url', route('admin.publications.show', [
                'kind' => 'buku',
                'publication' => $publication->id,
            ]))
            ->where('publications.data.0.continue_url', route('admin.publications.wizard', [
                'kind' => 'buku',
                'publication' => $publication->id,
            ]))
            ->where('publications.data.0.delete_url', route('admin.publications.destroy', [
                'kind' => 'buku',
                'publication' => $publication->id,
            ]))
        );

    $this->delete(route('admin.publications.destroy', [
        'kind' => 'buku',
        'publication' => $publication->id,
    ]))->assertRedirect(route('admin.publications.index', ['kind' => 'buku']));

    $archived = Publication::withTrashed()->findOrFail($publication->id);
    expect($archived->deleted_by)->toBe($admin->id)
        ->and($archived->statusLogs()->count())->toBe(1);
    $this->assertSoftDeleted('publications', ['id' => $publication->id]);
});

it('menampilkan detail terkunci dan riwayat status tanpa menimpa catatan sebelumnya', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = app(ManagePublicationDraft::class)->create($admin, PublicationType::Article);
    $publication->forceFill(['status' => PublicationStatus::Rejected, 'submitted_at' => now()])->save();
    PublicationStatusLog::factory()->for($publication)->create([
        'from_status' => PublicationStatus::UnderReview,
        'to_status' => PublicationStatus::Rejected,
        'note' => 'Bukti resmi belum memenuhi ketentuan.',
    ]);
    $this->actingAs($admin)->get('/admin/artikel/'.$publication->id)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('publication.status', 'rejected')
        ->where('publication.reference_number', $publication->reference_number)
        ->where('publication.can_edit', false)
        ->has('history', 2)
        ->where('history.0.to', 'Draft')
        ->where('history.1.from', 'Dalam Validasi')
        ->where('history.1.to', 'Ditolak')
        ->where('history.1.note', 'Bukti resmi belum memenuhi ketentuan.')
    );
});

it('menolak jenis URL yang tidak sesuai dengan record publikasi', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = Publication::factory()->for($admin, 'creator')->book()->create();
    $this->actingAs($admin)->get('/admin/artikel/'.$publication->id)->assertNotFound();
    $this->get('/admin/artikel/999999')->assertNotFound();
    $this->get('/admin/jenis-tidak-ada/baru')->assertNotFound();
});

it('menolak pencarian yang tidak sah', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $this->actingAs($admin)->get('/admin/artikel?q[]=a')->assertStatus(422);
    $this->get('/admin/artikel?q='.str_repeat('a', 151))->assertStatus(422);
});

it('menolak akses daftar, pembuatan dan detail oleh pengguna non-admin', function (UserRole $role) {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $user = User::factory()->withRole($role)->create();
    $publication = Publication::factory()->for($admin, 'creator')->create(['submitted_for' => $user->id]);
    $this->actingAs($user)->get('/admin/artikel')->assertForbidden();
    $this->get('/admin/artikel/daftar')->assertForbidden();
    $this->get('/admin/artikel/baru')->assertForbidden();
    $this->post('/admin/artikel/baru')->assertForbidden();
    $this->get('/admin/artikel/'.$publication->id)->assertForbidden();
    $this->assertDatabaseCount('publications', 1);
})->with([UserRole::Mahasiswa, UserRole::Dosen]);

it('mengharuskan login dan verifikasi email pada route admin publikasi', function () {
    $this->get('/admin/artikel')->assertRedirect(route('login'));
    $this->post('/admin/artikel/baru')->assertRedirect(route('login'));
    $admin = User::factory()->withRole(UserRole::Admin)->create(['email_verified_at' => null]);
    $this->actingAs($admin)->get('/admin/artikel')->assertRedirect(route('verification.notice'));
    $this->post('/admin/artikel/baru')->assertRedirect(route('verification.notice'));
    $this->assertDatabaseCount('publications', 0);
});
