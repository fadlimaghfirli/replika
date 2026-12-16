<?php

namespace Tests\Feature\Http\Middleware;

use App\Models\Author;
use App\Models\BidangIlmu;
use App\Models\JenisPublikasi;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HandleInertiaRequestsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_shared_notifications_include_no_more_than_five_pending_claims(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $field = BidangIlmu::create(['nama_bidang' => 'Pendidikan Informatika']);
        $type = JenisPublikasi::create(['nama_jenis' => 'Artikel Jurnal']);

        $latestAuthor = null;

        foreach (range(1, 6) as $number) {
            $publication = Publikasi::create([
                'bidang_ilmu_id' => $field->id,
                'jenis_publikasi_id' => $type->id,
                'judul' => 'Publikasi Kolaborasi '.$number,
                'abstrak' => 'Abstrak karya ilmiah.',
                'kata_kunci' => 'klaim, notifikasi',
                'tahun_terbit' => now()->year,
            ]);
            $latestAuthor = Author::create([
                'publikasi_id' => $publication->id,
                'user_id' => $student->id,
                'urutan_author' => 2,
                'status_klaim' => 'pending',
            ]);
            $latestAuthor->forceFill([
                'created_at' => now()->addSeconds($number),
                'updated_at' => now()->addSeconds($number),
            ])->save();
        }

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('notifications.items', 5)
                ->where('notifications.pending_claims_count', 6)
                ->where(
                    'notifications.items.0.url',
                    route('klaim.show', $latestAuthor),
                )
            );
    }

    public function test_admin_notifications_link_to_the_latest_pending_validation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $field = BidangIlmu::create(['nama_bidang' => 'Pendidikan Informatika']);
        $type = JenisPublikasi::create(['nama_jenis' => 'Artikel Jurnal']);
        $publication = Publikasi::create([
            'bidang_ilmu_id' => $field->id,
            'jenis_publikasi_id' => $type->id,
            'judul' => 'Ajuan Terbaru',
            'abstrak' => 'Abstrak karya ilmiah.',
            'kata_kunci' => 'validasi, terbaru',
            'tahun_terbit' => now()->year,
            'status_validasi' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('notifications.items', 1)
                ->where('notifications.pending_validations_count', 1)
                ->where(
                    'notifications.items.0.url',
                    route('admin.validasi.show', $publication),
                )
            );
    }
}
