<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class UserProfileAndPublicationSeedTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeded_accounts_resolve_their_active_profiles(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@replika.test')->firstOrFail();
        $dosen = User::where('email', 'dosen@replika.test')->firstOrFail();
        $mahasiswa = User::where('email', 'mahasiswa@replika.test')->firstOrFail();

        $this->assertTrue($admin->isAdmin());
        $this->assertInstanceOf(Admin::class, $admin->activeProfile());
        $this->assertInstanceOf(Admin::class, $admin->active_profile);

        $this->assertTrue($dosen->isDosen());
        $this->assertInstanceOf(Dosen::class, $dosen->activeProfile());

        $this->assertTrue($mahasiswa->isMahasiswa());
        $this->assertInstanceOf(Mahasiswa::class, $mahasiswa->activeProfile());
    }

    public function test_seeded_publications_include_claimable_authors_and_documents(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $dosen = User::where('email', 'dosen@replika.test')->firstOrFail();
        $claimablePublication = $dosen->publikasis()
            ->wherePivot('status_klaim', 'pending')
            ->firstOrFail();

        $this->assertSame('pending', $claimablePublication->pivot->status_klaim);
        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('publikasis', 3);
        $this->assertDatabaseCount('authors', 6);
        $this->assertDatabaseCount('dokumen_publikasis', 3);
        $this->assertDatabaseHas('publikasis', ['status_validasi' => 'approved']);
        $this->assertDatabaseHas('publikasis', ['status_validasi' => 'pending']);
        $this->assertDatabaseHas('publikasis', ['status_validasi' => 'revisi']);
        $this->assertModelExists($claimablePublication);
    }
}
