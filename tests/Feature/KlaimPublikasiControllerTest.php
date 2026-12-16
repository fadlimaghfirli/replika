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

class KlaimPublikasiControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_user_can_claim_their_pending_publication_and_add_it_to_their_portfolio(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $author = $this->createClaim($student);

        $this->actingAs($student)
            ->get(route('klaim.show', $author))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Klaim/Show')
                ->where('author.id', $author->id)
                ->where('publikasi.judul', 'Riset Kolaborasi')
                ->has('publikasi.authors', 1)
            );

        $this->actingAs($student)
            ->patch(route('klaim.update', $author), ['status_klaim' => 'claimed'])
            ->assertRedirect(route('klaim.index'))
            ->assertSessionHas('success', 'Publikasi berhasil ditambahkan ke portofolio Anda.');

        $this->assertDatabaseHas('authors', [
            'id' => $author->id,
            'status_klaim' => 'claimed',
        ]);
        $this->assertDatabaseHas('publikasis', [
            'id' => $author->publikasi_id,
            'status_validasi' => 'pending',
        ]);
        $this->actingAs($student)
            ->get(route('klaim.index', ['status' => 'claimed']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Klaim/Index')
                ->where('klaims.data.0.id', $author->id)
                ->where('klaims.data.0.status_klaim', 'claimed')
            );
    }

    public function test_user_cannot_view_or_update_another_users_claim(): void
    {
        $owner = User::factory()->create(['role' => 'mahasiswa']);
        $otherUser = User::factory()->create(['role' => 'dosen']);
        $author = $this->createClaim($owner);

        $this->actingAs($otherUser)
            ->get(route('klaim.show', $author))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->patch(route('klaim.update', $author), ['status_klaim' => 'rejected'])
            ->assertForbidden();

        $this->assertDatabaseHas('authors', [
            'id' => $author->id,
            'status_klaim' => 'pending',
        ]);
    }

    public function test_claim_decision_must_be_claimed_or_rejected(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $author = $this->createClaim($student);

        $this->actingAs($student)
            ->from(route('klaim.show', $author))
            ->patch(route('klaim.update', $author), ['status_klaim' => 'pending'])
            ->assertInvalid([
                'status_klaim' => 'Keputusan klaim harus berupa klaim atau penolakan.',
            ]);

        $this->assertDatabaseHas('authors', [
            'id' => $author->id,
            'status_klaim' => 'pending',
        ]);
    }

    private function createClaim(User $user): Author
    {
        $field = BidangIlmu::create(['nama_bidang' => 'Pendidikan Informatika']);
        $type = JenisPublikasi::create(['nama_jenis' => 'Artikel Jurnal']);
        $publication = Publikasi::create([
            'bidang_ilmu_id' => $field->id,
            'jenis_publikasi_id' => $type->id,
            'judul' => 'Riset Kolaborasi',
            'abstrak' => 'Abstrak karya ilmiah.',
            'kata_kunci' => 'riset, kolaborasi',
            'tahun_terbit' => now()->year,
            'status_validasi' => 'pending',
        ]);

        return Author::create([
            'publikasi_id' => $publication->id,
            'user_id' => $user->id,
            'urutan_author' => 2,
            'status_klaim' => 'pending',
        ]);
    }
}
