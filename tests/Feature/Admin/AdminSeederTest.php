<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

beforeEach(function (): void {
    config([
        'admin.name' => 'Administrator REPLIKA',
        'admin.email' => 'admin@replika.test',
        'admin.password' => 'Replika-Secure-Password-2026',
    ]);
});

it('creates the initial administrator account', function (): void {
    $this->seed(AdminSeeder::class);

    $admin = User::query()
        ->where('email', 'admin@replika.test')
        ->firstOrFail();

    expect($admin->name)->toBe('Administrator REPLIKA')
        ->and($admin->role)->toBe(UserRole::Admin)
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check(
            'Replika-Secure-Password-2026',
            $admin->password,
        ))->toBeTrue();
});

it('does not create duplicate administrator accounts', function (): void {
    $this->seed(AdminSeeder::class);

    $admin = User::query()
        ->where('email', 'admin@replika.test')
        ->firstOrFail();

    $originalPasswordHash = $admin->password;

    config([
        'admin.password' => 'Another-Secure-Password-2026',
    ]);

    $this->seed(AdminSeeder::class);

    expect(User::query()->count())->toBe(1)
        ->and($admin->fresh()->password)->toBe($originalPasswordHash);
});

it('does not promote an existing non-admin user', function (): void {
    $user = User::factory()->create([
        'email' => 'admin@replika.test',
    ]);

    expect(fn () => $this->seed(AdminSeeder::class))
        ->toThrow(RuntimeException::class);

    expect($user->fresh()->role)->toBe(UserRole::Mahasiswa);
});

it('requires administrator credentials', function (): void {
    config([
        'admin.name' => null,
        'admin.email' => null,
        'admin.password' => null,
    ]);

    expect(fn () => $this->seed(AdminSeeder::class))
        ->toThrow(RuntimeException::class);
});

it('rejects administrator passwords shorter than 16 characters', function (): void {
    config([
        'admin.password' => 'short-password',
    ]);

    expect(fn () => $this->seed(AdminSeeder::class))
        ->toThrow(RuntimeException::class);
});
