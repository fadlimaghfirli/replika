<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\BidangIlmu;
use App\Models\JenisPublikasi;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ValidasiPublikasiControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_approve_a_publication_and_the_validator_is_recorded(): void
    {
        $adminUser = User::factory()->create(['role' => 'admin']);
        $admin = Admin::create([
            'user_id' => $adminUser->id,
            'nip' => '198705152010011001',
            'nama' => $adminUser->name,
        ]);
        $publication = $this->createPublication();

        $this->actingAs($adminUser)
            ->patch(route('admin.validasi.update', $publication), [
                'status_validasi' => 'approved',
                'catatan' => '',
            ])
            ->assertRedirect(route('admin.validasi.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('publikasis', [
            'id' => $publication->id,
            'status_validasi' => 'approved',
            'catatan' => null,
            'admin_id' => $admin->id,
        ]);
    }

    public function test_revision_decision_requires_a_nonempty_evaluation_note(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $publication = $this->createPublication();

        $this->actingAs($admin)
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
    }

    public function test_non_admin_cannot_access_the_validation_queue(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);

        $this->actingAs($student)
            ->get(route('admin.validasi.index'))
            ->assertForbidden();
    }

    public function test_admin_can_open_the_validation_queue_and_publication_details(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $publication = $this->createPublication();
        $author = User::factory()->create(['role' => 'mahasiswa']);
        $publication->authors()->create([
            'user_id' => $author->id,
            'urutan_author' => 1,
            'status_klaim' => 'claimed',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.validasi.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Validasi/Index')
                ->where('filters.status', 'pending')
                ->where('publikasis.data.0.id', $publication->id)
            );

        $this->actingAs($admin)
            ->get(route('admin.validasi.show', $publication))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Validasi/Show')
                ->where('publikasi.id', $publication->id)
                ->has('publikasi.authors', 1)
            );
    }

    private function createPublication(): Publikasi
    {
        $field = BidangIlmu::create(['nama_bidang' => 'Pendidikan Informatika']);
        $type = JenisPublikasi::create(['nama_jenis' => 'Artikel Jurnal']);

        return Publikasi::create([
            'bidang_ilmu_id' => $field->id,
            'jenis_publikasi_id' => $type->id,
            'judul' => 'Ajuan Publikasi untuk Validasi',
            'abstrak' => 'Abstrak karya ilmiah.',
            'kata_kunci' => 'validasi, publikasi',
            'tahun_terbit' => now()->year,
            'status_validasi' => 'pending',
        ]);
    }
}
