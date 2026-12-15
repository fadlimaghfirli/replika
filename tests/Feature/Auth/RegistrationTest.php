<?php

namespace Tests\Feature\Auth;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'nim' => '2201010101',
            'angkatan' => '2022',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'role' => 'mahasiswa',
        ]);
        $this->assertDatabaseHas('mahasiswas', [
            'nim' => '2201010101',
            'nama' => 'Test User',
            'angkatan' => '2022',
        ]);
    }

    public function test_registration_rejects_a_duplicate_student_number(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => '2201010101',
            'nama' => $user->name,
            'angkatan' => '2022',
        ]);

        $this->from('/register')
            ->post('/register', [
                'name' => 'Another Student',
                'email' => 'another@example.com',
                'nim' => '2201010101',
                'angkatan' => '2022',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasErrors(['nim' => 'NIM sudah digunakan.']);

        $this->assertDatabaseMissing('users', ['email' => 'another@example.com']);
    }
}
