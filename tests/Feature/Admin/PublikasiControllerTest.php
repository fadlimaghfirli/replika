<?php

namespace Tests\Feature\Admin;

use App\Models\BidangIlmu;
use App\Models\JenisPublikasi;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublikasiControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_update_publication_metadata_without_changing_validation_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $publication = $this->createPublication();
        $field = BidangIlmu::create(['nama_bidang' => 'Rekayasa Perangkat Lunak']);
        $type = JenisPublikasi::create(['nama_jenis' => 'Prosiding']);

        $this->actingAs($admin)
            ->put(route('admin.publikasi.update', $publication), [
                'judul' => 'Judul Diperbarui',
                'abstrak' => 'Abstrak baru.',
                'kata_kunci' => 'baru, metadata',
                'bidang_ilmu_id' => $field->id,
                'jenis_publikasi_id' => $type->id,
                'penerbit_jurnal_id' => null,
                'tahun_terbit' => now()->year,
                'doi' => '10.1234/metadata',
                'url_publikasi' => 'https://example.test/paper',
            ])
            ->assertRedirect(route('admin.publikasi.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('publikasis', [
            'id' => $publication->id,
            'judul' => 'Judul Diperbarui',
            'status_validasi' => 'pending',
            'doi' => '10.1234/metadata',
        ]);
    }

    public function test_admin_permanently_deletes_a_publication_and_its_stored_document(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $publication = $this->createPublication();
        $documentPath = 'publikasi/paper.pdf';
        Storage::disk('public')->put($documentPath, '%PDF-1.4 document');
        $publication->dokumenPublikasis()->create([
            'nama_file' => 'paper.pdf',
            'file_path' => $documentPath,
            'tipe_dokumen' => 'naskah_artikel',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.publikasi.destroy', $publication))
            ->assertRedirect(route('admin.publikasi.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('publikasis', ['id' => $publication->id]);
        Storage::disk('public')->assertMissing($documentPath);
    }

    public function test_non_admin_cannot_manage_publications(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);

        $this->actingAs($student)
            ->get(route('admin.publikasi.index'))
            ->assertForbidden();
    }

    public function test_admin_can_open_the_publication_manager_and_metadata_editor(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $publication = $this->createPublication();

        $this->actingAs($admin)
            ->get(route('admin.publikasi.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Publikasi/Index')
                ->where('publikasis.data.0.id', $publication->id)
                ->where('summary.pending', 1)
            );

        $this->actingAs($admin)
            ->get(route('admin.publikasi.edit', $publication))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Publikasi/Edit')
                ->where('publikasi.id', $publication->id)
            );
    }

    private function createPublication(): Publikasi
    {
        $field = BidangIlmu::create(['nama_bidang' => 'Pendidikan Informatika']);
        $type = JenisPublikasi::create(['nama_jenis' => 'Artikel Jurnal']);

        return Publikasi::create([
            'bidang_ilmu_id' => $field->id,
            'jenis_publikasi_id' => $type->id,
            'judul' => 'Publikasi Admin',
            'abstrak' => 'Abstrak karya ilmiah.',
            'kata_kunci' => 'admin, publikasi',
            'tahun_terbit' => now()->year,
            'status_validasi' => 'pending',
        ]);
    }
}
