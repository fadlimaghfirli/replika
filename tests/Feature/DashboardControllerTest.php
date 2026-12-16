<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\BidangIlmu;
use App\Models\JenisPublikasi;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_student_dashboard_metrics_only_count_publications_authored_by_that_student(): void
    {
        $this->travelTo('2026-03-15 12:00:00');
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $otherStudent = User::factory()->create(['role' => 'mahasiswa']);
        $bidangIlmu = BidangIlmu::create(['nama_bidang' => 'Pendidikan Informatika']);
        $jenisPublikasi = JenisPublikasi::create([
            'nama_jenis' => 'Artikel Jurnal Nasional',
        ]);
        $this->createPublication(
            $student,
            $bidangIlmu,
            $jenisPublikasi,
            'pending',
        );
        $this->createPublication(
            $student,
            $bidangIlmu,
            $jenisPublikasi,
            'revisi',
        );
        $this->createPublication(
            $otherStudent,
            $bidangIlmu,
            $jenisPublikasi,
            'approved',
        );

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('isMahasiswa', true)
                ->where('totalPublikasi', 2)
                ->where('menungguValidasi', 1)
                ->where('perluRevisi', 1)
                ->where('monthlyPublications.2', 2)
            );
    }

    public function test_dosen_dashboard_shows_claim_counts_and_total_program_publications(): void
    {
        $this->travelTo('2026-03-15 12:00:00');
        $dosen = User::factory()->create(['role' => 'dosen']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $field = BidangIlmu::create(['nama_bidang' => 'Pendidikan Informatika']);
        $type = JenisPublikasi::create(['nama_jenis' => 'Artikel Jurnal']);
        $this->createPublication($dosen, $field, $type, 'approved');
        $pendingClaim = $this->createPublication($student, $field, $type, 'pending');
        Author::create([
            'publikasi_id' => $pendingClaim->id,
            'user_id' => $dosen->id,
            'urutan_author' => 2,
            'status_klaim' => 'pending',
        ]);

        $this->actingAs($dosen)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('isDosen', true)
                ->where('totalPublikasi', 1)
                ->where('menungguValidasi', 1)
                ->where('totalPublikasiProdi', 2)
            );
    }

    private function createPublication(
        User $author,
        BidangIlmu $bidangIlmu,
        JenisPublikasi $jenisPublikasi,
        string $status,
    ): Publikasi {
        $publikasi = Publikasi::create([
            'bidang_ilmu_id' => $bidangIlmu->id,
            'jenis_publikasi_id' => $jenisPublikasi->id,
            'judul' => 'Publikasi '.$status.' '.$author->id,
            'abstrak' => 'Abstrak uji.',
            'kata_kunci' => 'dashboard, uji',
            'tahun_terbit' => now()->year,
            'status_validasi' => $status,
        ]);
        $publikasi->authors()->create([
            'user_id' => $author->id,
            'urutan_author' => 1,
            'status_klaim' => 'claimed',
        ]);

        return $publikasi;
    }
}
