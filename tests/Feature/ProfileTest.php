<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\BidangIlmu;
use App\Models\Dosen;
use App\Models\JenisPublikasi;
use App\Models\Mahasiswa;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk();
    }

    public function test_profile_information_is_updated_in_the_user_and_student_profile(): void
    {
        $user = User::factory()->create();
        $mahasiswa = $this->createMahasiswaProfile($user);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'nim' => '2201010102',
                'angkatan' => '2023',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame('Test User', $user->refresh()->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertDatabaseHas('mahasiswas', [
            'id' => $mahasiswa->id,
            'nama' => 'Test User',
            'nim' => '2201010102',
            'angkatan' => '2023',
        ]);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();
        $this->createMahasiswaProfile($user);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
                'nim' => '2201010001',
                'angkatan' => '2022',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_dosen_profile_information_is_updated(): void
    {
        $user = User::factory()->create(['role' => 'dosen']);
        $dosen = Dosen::create([
            'user_id' => $user->id,
            'nidn' => '0015088703',
            'nama' => $user->name,
            'bidang_riset' => 'Sistem Informasi',
        ]);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => 'Dosen Diperbarui',
                'email' => $user->email,
                'nidn' => '0015088704',
                'bidang_riset' => 'Rekayasa Perangkat Lunak',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertDatabaseHas('dosens', [
            'id' => $dosen->id,
            'nama' => 'Dosen Diperbarui',
            'nidn' => '0015088704',
            'bidang_riset' => 'Rekayasa Perangkat Lunak',
        ]);
    }

    public function test_profile_portfolio_contains_only_publications_claimed_by_the_user(): void
    {
        $user = User::factory()->create(['role' => 'dosen']);
        $field = BidangIlmu::create(['nama_bidang' => 'Pendidikan Informatika']);
        $type = JenisPublikasi::create(['nama_jenis' => 'Artikel Jurnal']);
        $claimedPublication = $this->createPortfolioPublication(
            $user,
            $field,
            $type,
            'claimed',
        );
        $this->createPortfolioPublication($user, $field, $type, 'pending');

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Edit')
                ->has('portofolioPublikasi.data', 1)
                ->where('portofolioPublikasi.data.0.id', $claimedPublication->id)
                ->where(
                    'portofolioPublikasi.data.0.url',
                    route('dosen.publikasi.show', $claimedPublication),
                )
            );
    }

    public function test_admin_profile_information_is_updated(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $admin = Admin::create([
            'user_id' => $user->id,
            'nip' => '198705152010011001',
            'nama' => $user->name,
        ]);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => 'Admin Diperbarui',
                'email' => $user->email,
                'nip' => '198705152010011002',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertDatabaseHas('admins', [
            'id' => $admin->id,
            'nama' => 'Admin Diperbarui',
            'nip' => '198705152010011002',
        ]);
    }

    public function test_user_can_update_their_profile_photo_using_a_method_spoofed_post(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $mahasiswa = $this->createMahasiswaProfile($user, 'profiles/old-photo.jpg');
        Storage::disk('public')->put('profiles/old-photo.jpg', 'old photo');

        $this->actingAs($user)
            ->post('/profile', [
                '_method' => 'patch',
                'name' => 'Nama Baru',
                'email' => $user->email,
                'nim' => $mahasiswa->nim,
                'angkatan' => $mahasiswa->angkatan,
                'foto' => UploadedFile::fake()->image('foto-profil.png'),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $photoPath = $user->mahasiswa()->value('foto');

        $this->assertNotSame('profiles/old-photo.jpg', $photoPath);
        Storage::disk('public')->assertExists($photoPath);
        Storage::disk('public')->assertMissing('profiles/old-photo.jpg');
        $this->assertSame('Nama Baru', $user->refresh()->name);
        $this->assertSame('Nama Baru', $user->mahasiswa()->value('nama'));
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete('/profile', ['password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->delete('/profile', ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    private function createMahasiswaProfile(User $user, ?string $foto = null): Mahasiswa
    {
        return Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => '2201010001',
            'nama' => $user->name,
            'foto' => $foto,
            'angkatan' => '2022',
        ]);
    }

    private function createPortfolioPublication(
        User $user,
        BidangIlmu $bidangIlmu,
        JenisPublikasi $jenisPublikasi,
        string $claimStatus,
    ): Publikasi {
        $publikasi = Publikasi::create([
            'bidang_ilmu_id' => $bidangIlmu->id,
            'jenis_publikasi_id' => $jenisPublikasi->id,
            'judul' => 'Portofolio '.$claimStatus,
            'abstrak' => 'Abstrak karya ilmiah.',
            'kata_kunci' => 'portofolio, uji',
            'tahun_terbit' => now()->year,
            'status_validasi' => 'approved',
        ]);
        $publikasi->authors()->create([
            'user_id' => $user->id,
            'urutan_author' => 1,
            'status_klaim' => $claimStatus,
        ]);

        return $publikasi;
    }
}
