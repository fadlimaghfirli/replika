<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\BidangIlmu;
use App\Models\JenisPublikasi;
use App\Models\Mahasiswa;
use App\Models\PenerbitJurnal;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_management_pages_reject_non_admin_users(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);

        $this->actingAs($user)
            ->get(route('admin.data-master.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_and_update_users_with_their_role_profile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Mahasiswa Baru',
            'email' => 'mahasiswa.baru@example.test',
            'role' => 'mahasiswa',
            'nim' => '2201010101',
            'angkatan' => '2022',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'email' => 'mahasiswa.baru@example.test',
            'role' => 'mahasiswa',
        ]);
        $this->assertDatabaseHas('mahasiswas', [
            'nim' => '2201010101',
            'nama' => 'Mahasiswa Baru',
            'angkatan' => '2022',
        ]);

        $mahasiswa = User::query()->where('email', 'mahasiswa.baru@example.test')->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $mahasiswa), [
                'name' => 'Mahasiswa Diperbarui',
                'email' => $mahasiswa->email,
                'role' => 'mahasiswa',
                'nim' => '2201010102',
                'angkatan' => '2023',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('mahasiswas', [
            'user_id' => $mahasiswa->id,
            'nim' => '2201010102',
            'nama' => 'Mahasiswa Diperbarui',
            'angkatan' => '2023',
        ]);
    }

    public function test_admin_can_create_dosen_and_admin_profiles(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->post(route('admin.users.store'), [
            'name' => 'Dosen Baru',
            'email' => 'dosen.baru@example.test',
            'role' => 'dosen',
            'nidn' => '0015088704',
            'bidang_riset' => 'Sistem Informasi',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect();

        $this->post(route('admin.users.store'), [
            'name' => 'Admin Baru',
            'email' => 'admin.baru@example.test',
            'role' => 'admin',
            'nip' => '198705152010011002',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect();

        $this->assertDatabaseHas('dosens', [
            'nidn' => '0015088704',
            'nama' => 'Dosen Baru',
            'bidang_riset' => 'Sistem Informasi',
        ]);
        $this->assertDatabaseHas('admins', [
            'nip' => '198705152010011002',
            'nama' => 'Admin Baru',
        ]);
    }

    public function test_admin_cannot_delete_the_admin_account_in_use(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect()
            ->assertSessionHas('error', 'Akun admin yang sedang digunakan tidak dapat dihapus.');

        $this->assertModelExists($admin);
    }

    public function test_admin_cannot_delete_master_data_that_is_used_by_publications(): void
    {
        [$admin, $bidangIlmu, $jenisPublikasi, $penerbitJurnal] = $this->createPublicationMasterData();

        $this->actingAs($admin);

        foreach ([
            [$bidangIlmu, 'admin.bidang-ilmu.destroy'],
            [$jenisPublikasi, 'admin.jenis-publikasi.destroy'],
            [$penerbitJurnal, 'admin.penerbit-jurnal.destroy'],
        ] as [$model, $routeName]) {
            $this->delete(route($routeName, $model))
                ->assertRedirect()
                ->assertSessionHas('error');

            $this->assertModelExists($model);
        }
    }

    public function test_admin_can_manage_unreferenced_master_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->post(route('admin.bidang-ilmu.store'), [
            'nama_bidang' => 'Sistem Cerdas',
            'kode' => 'AI-10',
        ])->assertRedirect();

        $bidangIlmu = BidangIlmu::query()->where('kode', 'AI-10')->firstOrFail();

        $this->patch(route('admin.bidang-ilmu.update', $bidangIlmu), [
            'nama_bidang' => 'Kecerdasan Buatan',
            'kode' => 'AI-11',
        ])->assertRedirect();

        $this->delete(route('admin.bidang-ilmu.destroy', $bidangIlmu))
            ->assertRedirect();

        $this->assertDatabaseMissing('bidang_ilmus', ['id' => $bidangIlmu->id]);
    }

    /**
     * @return array{User, BidangIlmu, JenisPublikasi, PenerbitJurnal}
     */
    private function createPublicationMasterData(): array
    {
        $adminUser = User::factory()->create(['role' => 'admin']);
        $admin = Admin::create([
            'user_id' => $adminUser->id,
            'nip' => '198705152010011001',
            'nama' => $adminUser->name,
        ]);
        $mahasiswaUser = User::factory()->create(['role' => 'mahasiswa']);
        Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'nim' => '2201010001',
            'nama' => $mahasiswaUser->name,
            'angkatan' => '2022',
        ]);
        $bidangIlmu = BidangIlmu::create([
            'nama_bidang' => 'Rekayasa Perangkat Lunak',
            'kode' => 'SE-01',
        ]);
        $jenisPublikasi = JenisPublikasi::create([
            'nama_jenis' => 'Artikel Jurnal Nasional',
        ]);
        $penerbitJurnal = PenerbitJurnal::create([
            'nama_jurnal' => 'Jurnal Pendidikan Informatika',
            'akreditasi' => 'SINTA 3',
            'institusi' => 'Universitas Contoh',
        ]);

        Publikasi::create([
            'bidang_ilmu_id' => $bidangIlmu->id,
            'jenis_publikasi_id' => $jenisPublikasi->id,
            'penerbit_jurnal_id' => $penerbitJurnal->id,
            'admin_id' => $admin->id,
            'judul' => 'Pengembangan Aplikasi Repositori',
            'abstrak' => 'Abstrak penelitian.',
            'kata_kunci' => 'repositori, aplikasi',
            'tahun_terbit' => 2025,
            'status_validasi' => 'approved',
        ]);

        return [$adminUser, $bidangIlmu, $jenisPublikasi, $penerbitJurnal];
    }
}
