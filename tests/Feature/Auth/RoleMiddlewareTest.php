<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::middleware(['web', 'auth', 'role:admin'])
        ->get('/_testing/admin-only', function () {
            return response()->json([
                'message' => 'Akses Admin berhasil.',
            ]);
        });
});

it('allows admin to access admin-only routes', function (): void {
    $admin = User::factory()
        ->withRole(UserRole::Admin)
        ->create();

    $this->actingAs($admin)
        ->get('/_testing/admin-only')
        ->assertOk()
        ->assertJson([
            'message' => 'Akses Admin berhasil.',
        ]);
});

it('forbids mahasiswa from accessing admin-only routes', function (): void {
    $mahasiswa = User::factory()
        ->withRole(UserRole::Mahasiswa)
        ->create();

    $this->actingAs($mahasiswa)
        ->get('/_testing/admin-only')
        ->assertForbidden();
});

it('forbids dosen from accessing admin-only routes', function (): void {
    $dosen = User::factory()
        ->withRole(UserRole::Dosen)
        ->create();

    $this->actingAs($dosen)
        ->get('/_testing/admin-only')
        ->assertForbidden();
});

it('redirects guests to login', function (): void {
    $this->get('/_testing/admin-only')
        ->assertRedirect(route('login'));
});
