<?php

use App\Enums\UserRole;
use App\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk();
});

test('administrator dapat memperbarui nama dan alamat email', function () {
    $user = User::factory()->withRole(UserRole::Admin)->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Test User');
    expect($user->email)->toBe('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('email is stored in lowercase so the user can still log in', function () {
    $user = User::factory()->withRole(UserRole::Admin)->create();

    $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'Test@Example.com',
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->email)->toBe('test@example.com');

    $this->post(route('logout'));
    $this->assertGuest();

    $this->post(route('login.store'), [
        'login' => 'Test@Example.com',
        'password' => 'password',
    ])->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);
});

test('email must be unique regardless of case', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $user = User::factory()->withRole(UserRole::Admin)->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'Taken@Example.com',
        ]);

    $response
        ->assertSessionHasErrors('email')
        ->assertRedirect(route('profile.edit'));
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('pemilik akun tidak dapat menghapus akun melalui profil', function (UserRole $role) {
    $user = User::factory()->withRole($role)->create();

    $this->actingAs($user)->delete(route('profile.destroy'), [
        'password' => 'password',
    ])->assertForbidden();

    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseHas('users', ['id' => $user->id]);
})->with(['admin' => [UserRole::Admin], 'mahasiswa' => [UserRole::Mahasiswa], 'dosen' => [UserRole::Dosen]]);

test('email kampus tetap dikelola admin dan nama dapat diperbarui', function (UserRole $role) {
    $user = User::factory()->withRole($role)->create();
    $original = $user->email;
    $this->actingAs($user)->patch(route('profile.update'), [
        'name' => 'Nama Pengguna',
        'email' => 'berubah@example.test',
    ])->assertSessionHasErrors('email');

    expect($user->refresh()->email)->toBe($original);

    $this->patch(route('profile.update'), [
        'name' => 'Nama Baru',
        'email' => $original,
    ])->assertSessionHasNoErrors();

    expect($user->refresh()->name)->toBe('Nama Baru')
        ->and($user->email_verified_at)->not->toBeNull();
})->with(['mahasiswa' => [UserRole::Mahasiswa], 'dosen' => [UserRole::Dosen]]);
