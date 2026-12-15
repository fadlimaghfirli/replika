<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\BidangIlmu;
use App\Models\DokumenPublikasi;
use App\Models\JenisPublikasi;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DokumenPublikasiControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_approved_publication_documents_are_accessible_to_guests(): void
    {
        Storage::fake('public');
        $document = $this->createDocument('approved');

        $preview = $this->get(route('dokumen.preview', $document));
        $download = $this->get(route('dokumen.download', $document));

        $preview->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $download->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString(
            'inline',
            $preview->headers->get('Content-Disposition'),
        );
        $this->assertStringContainsString(
            'attachment',
            $download->headers->get('Content-Disposition'),
        );
    }

    public function test_pending_documents_are_not_accessible_to_guests_or_unrelated_users(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['role' => 'mahasiswa']);
        $otherUser = User::factory()->create(['role' => 'mahasiswa']);
        $document = $this->createDocument('pending', $owner);

        $this->get(route('dokumen.preview', $document))->assertForbidden();
        $this->actingAs($otherUser)
            ->get(route('dokumen.download', $document))
            ->assertForbidden();
    }

    public function test_publication_author_and_admin_can_access_unapproved_documents(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['role' => 'mahasiswa']);
        $coauthor = User::factory()->create(['role' => 'dosen']);
        $admin = User::factory()->create(['role' => 'admin']);
        $document = $this->createDocument('revisi', $owner);
        Author::create([
            'publikasi_id' => $document->publikasi_id,
            'user_id' => $coauthor->id,
            'urutan_author' => 2,
            'status_klaim' => 'pending',
        ]);

        $this->actingAs($coauthor)
            ->get(route('dokumen.preview', $document))
            ->assertOk();
        $this->actingAs($admin)
            ->get(route('dokumen.download', $document))
            ->assertOk();
    }

    public function test_missing_publication_document_returns_not_found_after_authorization(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['role' => 'mahasiswa']);
        $document = $this->createDocument('pending', $owner);
        Storage::disk('public')->delete($document->file_path);

        $this->actingAs($owner)
            ->get(route('dokumen.preview', $document))
            ->assertNotFound();
    }

    private function createDocument(
        string $status,
        ?User $author = null,
    ): DokumenPublikasi {
        $author ??= User::factory()->create(['role' => 'mahasiswa']);
        $bidangIlmu = BidangIlmu::create(['nama_bidang' => 'Sistem Informasi']);
        $jenisPublikasi = JenisPublikasi::create([
            'nama_jenis' => 'Artikel Jurnal Nasional',
        ]);
        $publikasi = Publikasi::create([
            'bidang_ilmu_id' => $bidangIlmu->id,
            'jenis_publikasi_id' => $jenisPublikasi->id,
            'judul' => 'Dokumen akses uji',
            'abstrak' => 'Abstrak uji.',
            'kata_kunci' => 'akses, dokumen',
            'tahun_terbit' => now()->year,
            'status_validasi' => $status,
        ]);
        $publikasi->authors()->create([
            'user_id' => $author->id,
            'urutan_author' => 1,
            'status_klaim' => 'claimed',
        ]);
        $filePath = 'publikasi/uji-'.$publikasi->id.'.pdf';
        Storage::disk('public')->put($filePath, '%PDF-1.4 document');

        return DokumenPublikasi::create([
            'publikasi_id' => $publikasi->id,
            'nama_file' => 'dokumen-uji.pdf',
            'file_path' => $filePath,
            'tipe_dokumen' => 'naskah_artikel',
        ]);
    }
}
