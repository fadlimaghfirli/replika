<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_dashboard_renders_database_metrics_and_current_year_monthly_totals(): void
    {
        $this->travelTo('2026-03-15 12:00:00');
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@replika.test')->firstOrFail();

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('totalPublikasi', 3)
            ->where('menungguValidasi', 1)
            ->where('totalMahasiswa', 2)
            ->where('monthlyPublications.2', 3)
            ->where('notifications.pending_validations_count', 1)
        );
    }

    public function test_shared_user_profile_and_pending_claim_count_use_the_authenticated_user(): void
    {
        $this->seed(DatabaseSeeder::class);
        $dosen = User::where('email', 'dosen@replika.test')->firstOrFail();
        $dosen->dosen()->update(['foto' => 'profiles/dosen.jpg']);

        $response = $this
            ->actingAs($dosen)
            ->withSession(['success' => 'Perubahan berhasil disimpan.'])
            ->get('/dashboard');

        $response->assertInertia(fn (Assert $page) => $page
            ->has('auth.user', fn (Assert $user) => $user
                ->where('id', $dosen->id)
                ->where('name', $dosen->name)
                ->where('email', $dosen->email)
                ->where('role', 'dosen')
                ->where('foto', 'profiles/dosen.jpg')
                ->missing('password')
                ->missing('remember_token')
            )
            ->where('flash.success', 'Perubahan berhasil disimpan.')
            ->where('notifications.pending_claims_count', 2)
            ->where('notifications.pending_validations_count', 0)
        );
    }
}
