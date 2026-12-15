<?php

namespace Tests\Feature\Mahasiswa;

use App\Models\Author;
use App\Models\BidangIlmu;
use App\Models\DokumenPublikasi;
use App\Models\JenisPublikasi;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublikasiControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_student_can_upload_publication_with_ordered_authors_and_pdf(): void
    {
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $coauthor = User::factory()->create(['role' => 'dosen']);
        [$bidangIlmu, $jenisPublikasi] = $this->createMasterData();
        $payload = $this->validPayload($student, $bidangIlmu, $jenisPublikasi);
        $payload['authors'][] = [
            'user_id' => $coauthor->id,
            'urutan_author' => 2,
        ];

        $response = $this->actingAs($student)
            ->post(route('mahasiswa.publikasi.store'), $payload);

        $publikasi = Publikasi::query()->where('judul', $payload['judul'])->firstOrFail();
        $document = $publikasi->dokumenPublikasis()->firstOrFail();

        $response->assertRedirect(route('mahasiswa.publikasi.show', $publikasi));
        $this->assertDatabaseHas('publikasis', [
            'id' => $publikasi->id,
            'status_validasi' => 'pending',
        ]);
        $this->assertDatabaseHas('authors', [
            'publikasi_id' => $publikasi->id,
            'user_id' => $student->id,
            'urutan_author' => 1,
            'status_klaim' => 'claimed',
        ]);
        $this->assertDatabaseHas('authors', [
            'publikasi_id' => $publikasi->id,
            'user_id' => $coauthor->id,
            'urutan_author' => 2,
            'status_klaim' => 'pending',
        ]);
        $this->assertSame('artikel.pdf', $document->nama_file);
        $this->assertSame('naskah_artikel', $document->tipe_dokumen);
        Storage::disk('public')->assertExists($document->file_path);
    }

    public function test_student_must_be_included_as_an_author(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $otherStudent = User::factory()->create(['role' => 'mahasiswa']);
        [$bidangIlmu, $jenisPublikasi] = $this->createMasterData();
        $payload = $this->validPayload($student, $bidangIlmu, $jenisPublikasi);
        $payload['authors'] = [[
            'user_id' => $otherStudent->id,
            'urutan_author' => 1,
        ]];

        $this->actingAs($student)
            ->post(route('mahasiswa.publikasi.store'), $payload)
            ->assertSessionHasErrors([
                'authors' => 'Anda harus tercatat sebagai salah satu penulis publikasi.',
            ]);

        $this->assertDatabaseMissing('publikasis', ['judul' => $payload['judul']]);
    }

    public function test_duplicate_authors_are_rejected(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        [$bidangIlmu, $jenisPublikasi] = $this->createMasterData();
        $payload = $this->validPayload($student, $bidangIlmu, $jenisPublikasi);
        $payload['authors'][] = [
            'user_id' => $student->id,
            'urutan_author' => 2,
        ];

        $this->actingAs($student)
            ->post(route('mahasiswa.publikasi.store'), $payload)
            ->assertSessionHasErrors('authors.1.user_id');
    }

    public function test_admin_accounts_cannot_be_added_as_publication_authors(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $admin = User::factory()->create(['role' => 'admin']);
        [$bidangIlmu, $jenisPublikasi] = $this->createMasterData();
        $payload = $this->validPayload($student, $bidangIlmu, $jenisPublikasi);
        $payload['authors'][] = [
            'user_id' => $admin->id,
            'urutan_author' => 2,
        ];

        $this->actingAs($student)
            ->post(route('mahasiswa.publikasi.store'), $payload)
            ->assertSessionHasErrors('authors.1.user_id');
    }

    public function test_non_pdf_uploads_are_rejected(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        [$bidangIlmu, $jenisPublikasi] = $this->createMasterData();
        $payload = $this->validPayload($student, $bidangIlmu, $jenisPublikasi);
        $payload['dokumens'][0]['file'] = UploadedFile::fake()->create(
            'artikel.txt',
            20,
            'text/plain',
        );

        $this->actingAs($student)
            ->post(route('mahasiswa.publikasi.store'), $payload)
            ->assertSessionHasErrors('dokumens.0.file');

        $this->assertDatabaseMissing('publikasis', ['judul' => $payload['judul']]);
    }

    public function test_pdf_uploads_over_ten_megabytes_are_rejected(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        [$bidangIlmu, $jenisPublikasi] = $this->createMasterData();
        $payload = $this->validPayload($student, $bidangIlmu, $jenisPublikasi);
        $payload['dokumens'][0]['file'] = UploadedFile::fake()->create(
            'artikel.pdf',
            10241,
            'application/pdf',
        );

        $this->actingAs($student)
            ->post(route('mahasiswa.publikasi.store'), $payload)
            ->assertSessionHasErrors('dokumens.0.file');
    }

    public function test_student_can_resubmit_revision_and_synchronize_authors_and_documents(): void
    {
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $retainedAuthor = User::factory()->create(['role' => 'dosen']);
        $removedAuthor = User::factory()->create(['role' => 'mahasiswa']);
        $newAuthor = User::factory()->create(['role' => 'mahasiswa']);
        [$bidangIlmu, $jenisPublikasi] = $this->createMasterData();
        $publikasi = $this->createPublication(
            $student,
            $bidangIlmu,
            $jenisPublikasi,
            'revisi',
        );
        $retained = Author::create([
            'publikasi_id' => $publikasi->id,
            'user_id' => $retainedAuthor->id,
            'urutan_author' => 2,
            'status_klaim' => 'claimed',
        ]);
        Author::create([
            'publikasi_id' => $publikasi->id,
            'user_id' => $removedAuthor->id,
            'urutan_author' => 3,
            'status_klaim' => 'pending',
        ]);
        $oldDocumentPath = 'publikasi/old-paper.pdf';
        Storage::disk('public')->put($oldDocumentPath, '%PDF-1.4 old');
        $oldDocument = DokumenPublikasi::create([
            'publikasi_id' => $publikasi->id,
            'nama_file' => 'old-paper.pdf',
            'file_path' => $oldDocumentPath,
            'tipe_dokumen' => 'naskah_artikel',
        ]);
        $payload = $this->validPayload($student, $bidangIlmu, $jenisPublikasi);
        $payload['judul'] = 'Judul publikasi setelah revisi';
        $payload['authors'] = [
            ['user_id' => $student->id, 'urutan_author' => 1],
            ['user_id' => $newAuthor->id, 'urutan_author' => 2],
            ['user_id' => $retainedAuthor->id, 'urutan_author' => 3],
        ];
        $payload['dokumens'] = [[
            'file' => UploadedFile::fake()->create(
                'new-paper.pdf',
                20,
                'application/pdf',
            ),
            'tipe_dokumen' => 'naskah_artikel',
        ]];
        $payload['deleted_dokumen_ids'] = [$oldDocument->id];

        $response = $this->actingAs($student)
            ->post(route('mahasiswa.publikasi.update', $publikasi), [
                ...$payload,
                '_method' => 'put',
            ]);

        $publikasi->refresh();
        $newDocument = $publikasi->dokumenPublikasis()
            ->where('nama_file', 'new-paper.pdf')
            ->firstOrFail();

        $response->assertRedirect(route('mahasiswa.publikasi.show', $publikasi));
        $response->assertSessionHas('success', 'Perbaikan berhasil dikirim ulang untuk validasi.');
        $this->assertSame('pending', $publikasi->status_validasi);
        $this->assertSame('Catatan revisi untuk diperbaiki.', $publikasi->catatan);
        $this->assertDatabaseHas('authors', [
            'publikasi_id' => $publikasi->id,
            'user_id' => $retainedAuthor->id,
            'urutan_author' => 3,
            'status_klaim' => 'claimed',
        ]);
        $this->assertDatabaseHas('authors', [
            'publikasi_id' => $publikasi->id,
            'user_id' => $newAuthor->id,
            'urutan_author' => 2,
            'status_klaim' => 'pending',
        ]);
        $this->assertDatabaseMissing('authors', [
            'publikasi_id' => $publikasi->id,
            'user_id' => $removedAuthor->id,
        ]);
        $this->assertDatabaseMissing('dokumen_publikasis', ['id' => $oldDocument->id]);
        Storage::disk('public')->assertMissing($oldDocumentPath);
        Storage::disk('public')->assertExists($newDocument->file_path);
    }

    public function test_student_cannot_remove_the_last_document(): void
    {
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'mahasiswa']);
        [$bidangIlmu, $jenisPublikasi] = $this->createMasterData();
        $publikasi = $this->createPublication($student, $bidangIlmu, $jenisPublikasi);
        $filePath = 'publikasi/only-document.pdf';
        Storage::disk('public')->put($filePath, '%PDF-1.4 document');
        $document = DokumenPublikasi::create([
            'publikasi_id' => $publikasi->id,
            'nama_file' => 'only-document.pdf',
            'file_path' => $filePath,
            'tipe_dokumen' => 'naskah_artikel',
        ]);
        $payload = $this->validPayload($student, $bidangIlmu, $jenisPublikasi);
        unset($payload['dokumens']);
        $payload['deleted_dokumen_ids'] = [$document->id];

        $this->actingAs($student)
            ->put(route('mahasiswa.publikasi.update', $publikasi), $payload)
            ->assertSessionHasErrors([
                'dokumens' => 'Publikasi harus memiliki minimal satu dokumen PDF.',
            ]);

        $this->assertDatabaseHas('dokumen_publikasis', ['id' => $document->id]);
    }

    public function test_student_deletes_publication_files_before_removing_the_publication(): void
    {
        Storage::fake('public');
        $student = User::factory()->create(['role' => 'mahasiswa']);
        [$bidangIlmu, $jenisPublikasi] = $this->createMasterData();
        $publikasi = $this->createPublication($student, $bidangIlmu, $jenisPublikasi);
        $filePath = 'publikasi/to-delete.pdf';
        Storage::disk('public')->put($filePath, '%PDF-1.4 document');
        $document = DokumenPublikasi::create([
            'publikasi_id' => $publikasi->id,
            'nama_file' => 'to-delete.pdf',
            'file_path' => $filePath,
            'tipe_dokumen' => 'lampiran',
        ]);

        $this->actingAs($student)
            ->delete(route('mahasiswa.publikasi.destroy', $publikasi))
            ->assertRedirect(route('mahasiswa.publikasi.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('publikasis', ['id' => $publikasi->id]);
        $this->assertDatabaseMissing('dokumen_publikasis', ['id' => $document->id]);
        Storage::disk('public')->assertMissing($filePath);
    }

    public function test_only_publication_authors_can_view_edit_or_delete_a_publication(): void
    {
        $owner = User::factory()->create(['role' => 'mahasiswa']);
        $otherStudent = User::factory()->create(['role' => 'mahasiswa']);
        [$bidangIlmu, $jenisPublikasi] = $this->createMasterData();
        $publikasi = $this->createPublication($owner, $bidangIlmu, $jenisPublikasi);

        $this->actingAs($otherStudent)
            ->get(route('mahasiswa.publikasi.show', $publikasi))
            ->assertForbidden();
        $this->actingAs($otherStudent)
            ->get(route('mahasiswa.publikasi.edit', $publikasi))
            ->assertForbidden();
        $this->actingAs($otherStudent)
            ->delete(route('mahasiswa.publikasi.destroy', $publikasi))
            ->assertForbidden();

        $this->assertModelExists($publikasi);
    }

    public function test_approved_publication_cannot_be_edited_or_deleted_by_a_student(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        [$bidangIlmu, $jenisPublikasi] = $this->createMasterData();
        $publikasi = $this->createPublication(
            $student,
            $bidangIlmu,
            $jenisPublikasi,
            'approved',
        );
        $payload = $this->validPayload($student, $bidangIlmu, $jenisPublikasi);

        $this->actingAs($student)
            ->get(route('mahasiswa.publikasi.edit', $publikasi))
            ->assertForbidden();
        $this->actingAs($student)
            ->put(route('mahasiswa.publikasi.update', $publikasi), $payload)
            ->assertForbidden();
        $this->actingAs($student)
            ->delete(route('mahasiswa.publikasi.destroy', $publikasi))
            ->assertForbidden();

        $this->assertModelExists($publikasi);
    }

    public function test_student_routes_require_student_role_and_authentication(): void
    {
        $this->get(route('mahasiswa.publikasi.index'))
            ->assertRedirect(route('login'));

        $dosen = User::factory()->create(['role' => 'dosen']);

        $this->actingAs($dosen)
            ->get(route('mahasiswa.publikasi.index'))
            ->assertForbidden();
    }

    public function test_student_index_shows_only_authored_publications_and_status_summary(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $otherStudent = User::factory()->create(['role' => 'mahasiswa']);
        [$bidangIlmu, $jenisPublikasi] = $this->createMasterData();
        $this->createPublication($student, $bidangIlmu, $jenisPublikasi, 'pending', 'Pending');
        $this->createPublication($student, $bidangIlmu, $jenisPublikasi, 'revisi', 'Revisi');
        $this->createPublication($otherStudent, $bidangIlmu, $jenisPublikasi, 'approved', 'Publikasi privat');

        $this->actingAs($student)
            ->get(route('mahasiswa.publikasi.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Mahasiswa/Publikasi/Index')
                ->where('summary.total', 2)
                ->where('summary.pending', 1)
                ->where('summary.revisi', 1)
                ->where('summary.approved', 0)
                ->has('publikasis.data', 2)
                ->missing('publikasis.data.0.file_path')
            );
    }

    /**
     * @return array{BidangIlmu, JenisPublikasi}
     */
    private function createMasterData(): array
    {
        return [
            BidangIlmu::create(['nama_bidang' => 'Rekayasa Perangkat Lunak']),
            JenisPublikasi::create(['nama_jenis' => 'Artikel Jurnal Nasional']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(
        User $student,
        BidangIlmu $bidangIlmu,
        JenisPublikasi $jenisPublikasi,
    ): array {
        return [
            'judul' => 'Penelitian Pendidikan Informatika',
            'abstrak' => 'Ringkasan penelitian.',
            'kata_kunci' => 'pendidikan, informatika',
            'bidang_ilmu_id' => $bidangIlmu->id,
            'jenis_publikasi_id' => $jenisPublikasi->id,
            'tahun_terbit' => now()->year,
            'authors' => [[
                'user_id' => $student->id,
                'urutan_author' => 1,
            ]],
            'dokumens' => [[
                'file' => UploadedFile::fake()->create(
                    'artikel.pdf',
                    20,
                    'application/pdf',
                ),
                'tipe_dokumen' => 'naskah_artikel',
            ]],
        ];
    }

    private function createPublication(
        User $author,
        BidangIlmu $bidangIlmu,
        JenisPublikasi $jenisPublikasi,
        string $status = 'pending',
        string $title = 'Publikasi uji',
    ): Publikasi {
        $publikasi = Publikasi::create([
            'bidang_ilmu_id' => $bidangIlmu->id,
            'jenis_publikasi_id' => $jenisPublikasi->id,
            'judul' => $title,
            'abstrak' => 'Abstrak uji.',
            'kata_kunci' => 'uji, publikasi',
            'tahun_terbit' => now()->year,
            'status_validasi' => $status,
            'catatan' => $status === 'revisi' ? 'Catatan revisi untuk diperbaiki.' : null,
        ]);
        $publikasi->authors()->create([
            'user_id' => $author->id,
            'urutan_author' => 1,
            'status_klaim' => 'claimed',
        ]);

        return $publikasi;
    }
}
