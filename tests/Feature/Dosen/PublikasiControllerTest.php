<?php

namespace Tests\Feature\Dosen;

use App\Models\BidangIlmu;
use App\Models\JenisPublikasi;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublikasiControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_dosen_sees_only_claimed_publications_in_their_collection(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen']);
        $otherDosen = User::factory()->create(['role' => 'dosen']);
        $claimedPublication = $this->createPublication($dosen, 'claimed', 'approved');
        $this->createPublication($dosen, 'pending', 'pending');
        $this->createPublication($otherDosen, 'claimed', 'approved');

        $this->actingAs($dosen)
            ->get(route('dosen.publikasi.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dosen/Publikasi/Index')
                ->where('tab', 'saya')
                ->has('publikasis.data', 1)
                ->where('publikasis.data.0.id', $claimedPublication->id)
                ->where('summary.claimed', 1)
                ->where('summary.pending', 1)
            );
    }

    public function test_only_dosen_can_access_the_dosen_publication_pages(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);

        $this->actingAs($student)
            ->get(route('dosen.publikasi.index'))
            ->assertForbidden();
    }

    public function test_dosen_can_view_an_approved_publication_with_its_authors(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen']);
        $publication = $this->createPublication($dosen, 'claimed', 'approved');

        $this->actingAs($dosen)
            ->get(route('dosen.publikasi.show', $publication))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dosen/Publikasi/Show')
                ->where('publikasi.id', $publication->id)
                ->has('publikasi.authors', 1)
            );
    }

    private function createPublication(User $author, string $claimStatus, string $validationStatus): Publikasi
    {
        $field = BidangIlmu::firstOrCreate(['nama_bidang' => 'Pendidikan Informatika']);
        $type = JenisPublikasi::firstOrCreate(['nama_jenis' => 'Artikel Jurnal']);
        $publication = Publikasi::create([
            'bidang_ilmu_id' => $field->id,
            'jenis_publikasi_id' => $type->id,
            'judul' => 'Publikasi '.$author->id.' '.$claimStatus,
            'abstrak' => 'Abstrak karya ilmiah.',
            'kata_kunci' => 'dosen, riset',
            'tahun_terbit' => now()->year,
            'status_validasi' => $validationStatus,
        ]);
        $publication->authors()->create([
            'user_id' => $author->id,
            'urutan_author' => 1,
            'status_klaim' => $claimStatus,
        ]);

        return $publication;
    }
}
