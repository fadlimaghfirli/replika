<?php

use App\Actions\Publications\ManagePublicationDraft;
use App\Actions\Publications\ManagePublicationMetadata;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\ArticleType;
use App\Models\Indexing;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

function indexingRevisionFixture(): array
{
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = app(ManagePublicationDraft::class)->create($admin, PublicationType::Article);
    $publication->current_step = 2;
    $publication->save();

    return [$admin, $publication];
}

function indexingRevisionPayload(array $overrides = []): array
{
    return array_replace(array_fill_keys([
        'article_type_id', 'journal_name', 'publisher', 'issn', 'eissn', 'volume', 'issue', 'pages', 'doi',
        'publication_date', 'sinta_rank', 'publication_url',
    ], null), ['indexing_ids' => []], $overrides);
}

it('menyimpan beberapa indeksasi dan membedakan akreditasi yang belum diisi dari tidak terakreditasi', function () {
    [$admin, $publication] = indexingRevisionFixture();
    $ids = Indexing::query()->orderBy('id')->limit(2)->pluck('id')->all();
    $action = app(ManagePublicationMetadata::class);
    $category = ArticleType::create(['name' => 'Jurnal indeksasi']);
    $payload = indexingRevisionPayload(['article_type_id' => $category->id, 'journal_name' => 'Jurnal Uji', 'indexing_ids' => $ids, 'sinta_rank' => '0']);
    $result = $action->save($admin, $publication->id, $payload);
    $action->assertMetadataComplete($result);
    expect($result->articleDetail->sinta_rank)->toBe(0)
        ->and($result->articleDetail->indexings()->orderBy('indexings.id')->pluck('indexings.id')->all())->toBe($ids);
    $result = $action->save($admin, $publication->id, indexingRevisionPayload(['indexing_ids' => $ids, 'sinta_rank' => null]));
    expect($result->articleDetail->sinta_rank)->toBeNull();
});

it('mempertahankan konfirmasi jika pilihan sama dan membatalkan saat indeksasi atau peringkat berubah', function () {
    [$admin, $publication] = indexingRevisionFixture();
    $ids = Indexing::query()->orderBy('id')->limit(2)->pluck('id')->all();
    $action = app(ManagePublicationMetadata::class);
    $payload = indexingRevisionPayload(['indexing_ids' => $ids, 'sinta_rank' => 2]);
    $result = $action->save($admin, $publication->id, $payload);
    $result->forceFill(['author_consent_confirmed_at' => now(), 'author_consent_confirmed_by' => $admin->id])->save();
    $same = $action->save($admin, $publication->id, array_replace($payload, ['indexing_ids' => array_reverse($ids)]));
    expect($same->author_consent_confirmed_at)->not->toBeNull();
    $changed = $action->save($admin, $publication->id, array_replace($payload, ['indexing_ids' => [$ids[0]]]));
    expect($changed->author_consent_confirmed_at)->toBeNull();
    $changed->forceFill(['author_consent_confirmed_at' => now(), 'author_consent_confirmed_by' => $admin->id])->save();
    $rankChanged = $action->save($admin, $publication->id, array_replace($payload, ['indexing_ids' => [$ids[0]], 'sinta_rank' => 3]));
    expect($rankChanged->author_consent_confirmed_at)->toBeNull()->and($rankChanged->author_consent_confirmed_by)->toBeNull();
});

it('menolak nilai indeksasi dan akreditasi yang tidak sah', function (array $overrides) {
    [$admin, $publication] = indexingRevisionFixture();
    expect(fn () => app(ManagePublicationMetadata::class)->save($admin, $publication->id, indexingRevisionPayload($overrides)))->toThrow(ValidationException::class);
    expect($publication->articleDetail()->exists())->toBeFalse();
})->with([
    'peringkat di luar rentang' => [['sinta_rank' => 7]],
    'peringkat negatif' => [['sinta_rank' => -1]],
    'indeksasi tidak ditemukan' => [['indexing_ids' => [99999999]]],
    'indeksasi ganda' => [['indexing_ids' => [1, '1']]],
    'indeksasi bukan array' => [['indexing_ids' => 'Scopus']],
    'teks lama tidak bisa ditulis melalui action' => [['indexing' => 'Scopus']],
]);

it('mempertahankan indeksasi historis nonaktif dan menolak pemilihan baru', function () {
    [$admin, $publication] = indexingRevisionFixture();
    $entry = Indexing::query()->firstOrFail();
    $action = app(ManagePublicationMetadata::class);
    $payload = indexingRevisionPayload(['indexing_ids' => [$entry->id]]);
    $action->save($admin, $publication->id, $payload);
    $entry->update(['is_active' => false]);
    $action->save($admin, $publication->id, $payload);
    $other = app(ManagePublicationDraft::class)->create($admin, PublicationType::Article);
    expect(fn () => $action->save($admin, $other->id, $payload))->toThrow(ValidationException::class);
    $action->save($admin, $publication->id, indexingRevisionPayload());
    expect(fn () => $action->save($admin, $publication->id, $payload))->toThrow(ValidationException::class);
});

it('memblokir penghapusan Data Master yang masih dipakai artikel', function () {
    [$admin, $publication] = indexingRevisionFixture();
    $entry = Indexing::query()->firstOrFail();
    app(ManagePublicationMetadata::class)->save($admin, $publication->id, indexingRevisionPayload(['indexing_ids' => [$entry->id]]));
    $url = '/admin/data-master?group=indeksasi-publikasi';
    $this->actingAs($admin)->from($url)->delete('/admin/data-master/indeksasi-publikasi/'.$entry->id)->assertRedirect($url)->assertSessionHasErrors('deletion');
    $this->assertDatabaseHas('indexings', ['id' => $entry->id]);
});

it('menyimpan dan memuat ulang indeksasi melalui HTTP dan hanya menampilkan opsi historis yang terkait', function () {
    $this->withoutVite();
    [$admin, $publication] = indexingRevisionFixture();
    $entry = Indexing::query()->firstOrFail();
    $url = '/admin/artikel/'.$publication->id.'/wizard/metadata';
    $this->actingAs($admin)->from($url)->patch($url, ['metadata' => indexingRevisionPayload(['indexing_ids' => [$entry->id], 'sinta_rank' => '2']), 'advance' => false])->assertSessionHasNoErrors()->assertRedirect($url);
    $entry->update(['is_active' => false]);
    Indexing::create(['name' => 'Indeks nonaktif lainnya', 'is_active' => false]);
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->component('admin/publications/metadata')->where('metadata.sinta_rank', '2')->where('metadata.indexing_ids', [$entry->id])->has('indexingOptions', 5));
});

it('membatalkan relasi indeksasi jika transaksi penyimpanan induk gagal', function () {
    [$admin, $publication] = indexingRevisionFixture();
    $entry = Indexing::query()->firstOrFail();
    $action = app(ManagePublicationMetadata::class);
    $action->save($admin, $publication->id, indexingRevisionPayload());
    Event::listen('eloquent.saving: '.Publication::class, function (): void {
        throw new RuntimeException('Gagal menyimpan induk.');
    });
    expect(fn () => $action->save($admin, $publication->id, indexingRevisionPayload(['indexing_ids' => [$entry->id], 'sinta_rank' => 1])))->toThrow(RuntimeException::class);
    expect($publication->articleDetail()->sole()->sinta_rank)->toBeNull();
    $this->assertDatabaseMissing('article_detail_indexing', ['publication_id' => $publication->id, 'indexing_id' => $entry->id]);
});

it('memetakan indeksasi lama yang dikenali tanpa menghapus teks mentah atau menebak peringkat ambigu', function () {
    [$admin, $publication] = indexingRevisionFixture();
    $other = app(ManagePublicationDraft::class)->create($admin, PublicationType::Article);
    $raw = 'SCOPUS; GARUDA, SINTA 2; indeks belum dikenal';
    $ambiguous = 'SINTA 1, SINTA 3';
    DB::table('article_details')->insert([
        ['publication_id' => $publication->id, 'indexing' => $raw],
        ['publication_id' => $other->id, 'indexing' => $ambiguous],
    ]);
    $migration = require database_path('migrations/2027_01_01_040003_seed_and_map_legacy_article_indexings.php');
    $migration->up();
    $migration->up();
    $detail = $publication->articleDetail()->sole();
    expect($detail->indexing)->toBe($raw)
        ->and($detail->sinta_rank)->toBe(2)
        ->and($detail->indexings()->orderBy('indexings.name')->pluck('indexings.name')->all())->toBe(['GARUDA', 'Scopus']);
    expect($other->articleDetail()->sole()->sinta_rank)->toBeNull()
        ->and($other->articleDetail()->sole()->indexing)->toBe($ambiguous);
    $this->assertDatabaseCount('indexings', 5);
});
