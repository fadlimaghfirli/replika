<?php

use App\Models\Admin;
use App\Models\BidangIlmu;
use App\Models\DokumenPublikasi;
use App\Models\JenisPublikasi;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('guest can search only approved publications and cannot view a pending detail', function () {
    $approved = createReplikaPublication('approved', 'Karya tentang pembelajaran digital');
    createReplikaPublication('pending', 'Riset pembelajaran digital tertunda');

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/Home')
            ->where('statistics.publications', 1)
            ->where('statistics.authors', 1)
            ->where('statistics.fields', 1)
            ->has('latestPublications', 1)
            ->has('fields', 1)
            ->where('fields.0.publikasi_approved_count', 1));

    $this->get(route('katalog.index', ['q' => 'pembelajaran digital']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/Katalog')
            ->has('publikasis.data', 1)
            ->where('publikasis.data.0.id', $approved->id));

    $this->get(route('katalog.show', $approved))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/Show')
            ->where('publikasi.id', $approved->id)
            ->where('publikasi.authors.0.urutan_author', 1));

    $this->get(route('public.tentang'))
        ->assertInertia(fn (Assert $page) => $page->component('Public/Tentang'));

    $this->get(route('public.panduan'))
        ->assertInertia(fn (Assert $page) => $page->component('Public/Panduan'));

    $this->getJson(route('search.quick', ['q' => 'pembelajaran']))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $approved->id)
        ->assertJsonPath('0.tahun_terbit', now()->year)
        ->assertJsonMissingPath('0.abstrak');

    $pending = Publikasi::query()
        ->where('status_validasi', 'pending')
        ->firstOrFail();

    $this->get(route('katalog.show', $pending))
        ->assertNotFound();
});

test('public latest publications and quick search each return at most six records', function () {
    foreach (range(1, 7) as $number) {
        createReplikaPublication('approved', 'Kajian pengindeksan publikasi '.$number);
    }

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/Home')
            ->has('latestPublications', 6));

    $this->getJson(route('search.quick', ['q' => 'pengindeksan']))
        ->assertOk()
        ->assertJsonCount(6);
});

test('guest can download approved documents but is forbidden from pending documents', function () {
    Storage::fake('public');
    $approvedDocument = createReplikaDocument('approved');
    $pendingDocument = createReplikaDocument('pending');

    $this->get(route('dokumen.download', $approvedDocument))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->get(route('katalog.show', $approvedDocument->publikasi))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/Show')
            ->where(
                'publikasi.dokumens.0.download_url',
                route('dokumen.download', $approvedDocument),
            ));

    $this->get(route('dokumen.download', $pendingDocument))
        ->assertForbidden();
});

test('student and lecturer are forbidden from all admin management routes', function () {
    $routes = [
        'admin.data-master.index',
        'admin.users.index',
        'admin.validasi.index',
    ];

    foreach (['mahasiswa', 'dosen'] as $role) {
        $user = User::factory()->create(['role' => $role]);

        foreach ($routes as $routeName) {
            $this->actingAs($user)
                ->get(route($routeName))
                ->assertForbidden();
        }
    }
});

test('admin can manage a field of study but cannot delete one used by a publication', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->post(route('admin.bidang-ilmu.store'), [
            'nama_bidang' => 'Sistem Cerdas',
            'kode' => 'AI-20',
        ])
        ->assertRedirect();

    $field = BidangIlmu::query()->where('kode', 'AI-20')->firstOrFail();

    $this->patch(route('admin.bidang-ilmu.update', $field), [
        'nama_bidang' => 'Kecerdasan Buatan',
        'kode' => 'AI-21',
    ])->assertRedirect();

    $field->refresh();
    expect($field->nama_bidang)->toBe('Kecerdasan Buatan');
    expect($field->kode)->toBe('AI-21');

    createReplikaPublication('approved', 'Publikasi pada bidang yang digunakan', $field);

    $this->delete(route('admin.bidang-ilmu.destroy', $field))
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->assertModelExists($field);
});

test('student upload stores a pending publication and pending lecturer coauthor claim', function () {
    Storage::fake('public');
    $student = User::factory()->create(['role' => 'mahasiswa']);
    $lecturer = User::factory()->create(['role' => 'dosen']);
    $field = BidangIlmu::create(['nama_bidang' => 'Media Pembelajaran']);
    $type = JenisPublikasi::create(['nama_jenis' => 'Artikel Jurnal Nasional']);

    $response = $this->actingAs($student)->post(route('mahasiswa.publikasi.store'), [
        'judul' => 'Pengembangan Media Belajar Digital',
        'abstrak' => 'Abstrak penelitian media belajar.',
        'kata_kunci' => 'media belajar, pendidikan',
        'bidang_ilmu_id' => $field->id,
        'jenis_publikasi_id' => $type->id,
        'tahun_terbit' => now()->year,
        'authors' => [
            ['user_id' => $student->id, 'urutan_author' => 1],
            ['user_id' => $lecturer->id, 'urutan_author' => 2],
        ],
        'dokumens' => [[
            'file' => UploadedFile::fake()->create('naskah.pdf', 20, 'application/pdf'),
            'tipe_dokumen' => 'naskah_artikel',
        ]],
    ]);

    $publication = Publikasi::query()
        ->where('judul', 'Pengembangan Media Belajar Digital')
        ->firstOrFail();
    $document = $publication->dokumenPublikasis()->firstOrFail();

    $response->assertRedirect(route('mahasiswa.publikasi.show', $publication));
    $this->assertDatabaseHas('publikasis', [
        'id' => $publication->id,
        'status_validasi' => 'pending',
    ]);
    $this->assertDatabaseHas('authors', [
        'publikasi_id' => $publication->id,
        'user_id' => $student->id,
        'status_klaim' => 'claimed',
    ]);
    $this->assertDatabaseHas('authors', [
        'publikasi_id' => $publication->id,
        'user_id' => $lecturer->id,
        'status_klaim' => 'pending',
    ]);
    Storage::disk('public')->assertExists($document->file_path);
});

test('lecturer can claim an assigned publication and cannot claim another users record', function () {
    $lecturer = User::factory()->create(['role' => 'dosen']);
    $otherLecturer = User::factory()->create(['role' => 'dosen']);
    $publication = createReplikaPublication('pending', 'Publikasi untuk klaim');
    $assignedClaim = $publication->authors()->create([
        'user_id' => $lecturer->id,
        'urutan_author' => 2,
        'status_klaim' => 'pending',
    ]);
    $otherClaim = $publication->authors()->create([
        'user_id' => $otherLecturer->id,
        'urutan_author' => 3,
        'status_klaim' => 'pending',
    ]);

    $this->actingAs($lecturer)
        ->patch(route('klaim.update', $assignedClaim), [
            'status_klaim' => 'claimed',
        ])
        ->assertRedirect(route('klaim.index'));

    $this->assertDatabaseHas('authors', [
        'id' => $assignedClaim->id,
        'status_klaim' => 'claimed',
    ]);

    $this->patch(route('klaim.update', $otherClaim), [
        'status_klaim' => 'claimed',
    ])->assertForbidden();

    $this->assertDatabaseHas('authors', [
        'id' => $otherClaim->id,
        'status_klaim' => 'pending',
    ]);
});

test('admin must give a revision note and approved publication appears in the public catalog', function () {
    $adminUser = User::factory()->create(['role' => 'admin']);
    $admin = Admin::create([
        'user_id' => $adminUser->id,
        'nip' => '198705152010011020',
        'nama' => $adminUser->name,
    ]);
    $publication = createReplikaPublication('pending', 'Publikasi siap divalidasi');

    $this->actingAs($adminUser)
        ->from(route('admin.validasi.show', $publication))
        ->patch(route('admin.validasi.update', $publication), [
            'status_validasi' => 'revisi',
            'catatan' => '',
        ])
        ->assertInvalid([
            'catatan' => 'Catatan evaluasi wajib diisi saat publikasi dikembalikan untuk revisi.',
        ]);

    $this->assertDatabaseHas('publikasis', [
        'id' => $publication->id,
        'status_validasi' => 'pending',
        'admin_id' => null,
    ]);

    $this->patch(route('admin.validasi.update', $publication), [
        'status_validasi' => 'revisi',
        'catatan' => 'Mohon lengkapi hasil penelitian.',
    ])->assertRedirect(route('admin.validasi.index'));

    $this->assertDatabaseHas('publikasis', [
        'id' => $publication->id,
        'status_validasi' => 'revisi',
        'catatan' => 'Mohon lengkapi hasil penelitian.',
        'admin_id' => $admin->id,
    ]);

    $this->patch(route('admin.validasi.update', $publication), [
        'status_validasi' => 'approved',
        'catatan' => '',
    ])->assertRedirect(route('admin.validasi.index'));

    $this->assertDatabaseHas('publikasis', [
        'id' => $publication->id,
        'status_validasi' => 'approved',
        'admin_id' => $admin->id,
    ]);

    $this->get(route('katalog.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/Katalog')
            ->where('publikasis.data.0.id', $publication->id));
});

test('student can resubmit revision but is forbidden from editing an approved publication', function () {
    Storage::fake('public');
    $student = User::factory()->create(['role' => 'mahasiswa']);
    $field = BidangIlmu::create(['nama_bidang' => 'Jaringan Komputer']);
    $type = JenisPublikasi::create(['nama_jenis' => 'Artikel Jurnal']);
    $publication = createReplikaPublication(
        'revisi',
        'Publikasi perlu perbaikan',
        $field,
        $type,
    );
    $publication->authors()->create([
        'user_id' => $student->id,
        'urutan_author' => 2,
        'status_klaim' => 'claimed',
    ]);
    $filePath = 'publikasi/revisi.pdf';
    Storage::disk('public')->put($filePath, '%PDF-1.4 naskah');
    $publication->dokumenPublikasis()->create([
        'nama_file' => 'revisi.pdf',
        'file_path' => $filePath,
        'tipe_dokumen' => 'naskah_artikel',
    ]);

    $payload = [
        'judul' => 'Publikasi selesai diperbaiki',
        'abstrak' => 'Abstrak yang sudah diperbaiki.',
        'kata_kunci' => 'jaringan, revisi',
        'bidang_ilmu_id' => $field->id,
        'jenis_publikasi_id' => $type->id,
        'tahun_terbit' => now()->year,
        'authors' => [
            ['user_id' => $student->id, 'urutan_author' => 1],
        ],
    ];

    $this->actingAs($student)
        ->put(route('mahasiswa.publikasi.update', $publication), $payload)
        ->assertRedirect(route('mahasiswa.publikasi.show', $publication));

    $this->assertDatabaseHas('publikasis', [
        'id' => $publication->id,
        'judul' => 'Publikasi selesai diperbaiki',
        'status_validasi' => 'pending',
    ]);

    $publication->update(['status_validasi' => 'approved']);

    $this->get(route('mahasiswa.publikasi.edit', $publication))
        ->assertForbidden();

    $this->put(route('mahasiswa.publikasi.update', $publication), $payload)
        ->assertForbidden();
});

function createReplikaPublication(
    string $status,
    string $title,
    ?BidangIlmu $field = null,
    ?JenisPublikasi $type = null,
): Publikasi {
    $field ??= BidangIlmu::firstOrCreate(['nama_bidang' => 'Pendidikan Informatika']);
    $type ??= JenisPublikasi::firstOrCreate(['nama_jenis' => 'Artikel Jurnal Nasional']);
    $author = User::factory()->create(['role' => 'mahasiswa']);
    $publication = Publikasi::create([
        'bidang_ilmu_id' => $field->id,
        'jenis_publikasi_id' => $type->id,
        'judul' => $title,
        'abstrak' => 'Abstrak publikasi untuk pengujian.',
        'kata_kunci' => 'pembelajaran digital, pengujian',
        'tahun_terbit' => now()->year,
        'status_validasi' => $status,
    ]);
    $publication->authors()->create([
        'user_id' => $author->id,
        'urutan_author' => 1,
        'status_klaim' => 'claimed',
    ]);

    return $publication;
}

function createReplikaDocument(string $status): DokumenPublikasi
{
    $publication = createReplikaPublication($status, 'Publikasi dengan dokumen '.$status);
    $filePath = 'publikasi/'.$status.'-'.$publication->id.'.pdf';
    Storage::disk('public')->put($filePath, '%PDF-1.4 dokumen uji');

    return $publication->dokumenPublikasis()->create([
        'nama_file' => $status.'.pdf',
        'file_path' => $filePath,
        'tipe_dokumen' => 'naskah_artikel',
    ]);
}
