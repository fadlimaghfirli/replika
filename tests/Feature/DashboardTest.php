<?php

use App\Enums\UserRole;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));

    $response->assertRedirect(route('login'));
});

test('authenticated users are redirected to their role dashboard', function (
    UserRole $role,
    string $routeName,
) {
    $user = User::factory()->withRole($role)->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertRedirect(route($routeName));
})->with([
    'admin' => [UserRole::Admin, 'admin.dashboard'],
    'mahasiswa' => [UserRole::Mahasiswa, 'mahasiswa.dashboard'],
    'dosen' => [UserRole::Dosen, 'dosen.dashboard'],
]);

test('users can visit their own role dashboard', function (
    UserRole $role,
    string $routeName,
) {
    $user = User::factory()->withRole($role)->create();

    $response = $this->actingAs($user)->get(route($routeName));

    $response->assertOk();
})->with([
    'admin' => [UserRole::Admin, 'admin.dashboard'],
    'mahasiswa' => [UserRole::Mahasiswa, 'mahasiswa.dashboard'],
    'dosen' => [UserRole::Dosen, 'dosen.dashboard'],
]);

test('mahasiswa cannot access admin dashboard', function () {
    $mahasiswa = User::factory()
        ->withRole(UserRole::Mahasiswa)
        ->create();

    $this->actingAs($mahasiswa)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});
