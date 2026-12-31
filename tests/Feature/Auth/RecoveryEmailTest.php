<?php

use App\Models\User;
use App\Notifications\AccountLinkNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->withoutVite();
    Notification::fake();
});

it('memerlukan kata sandi saat ini untuk memasang email pemulihan', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('recovery.store'), [
        'recovery_email' => 'pribadi@example.test',
        'current_password' => 'salah',
    ])->assertSessionHasErrors('current_password');

    Notification::assertNothingSent();
    expect($user->refresh()->recovery_email)->toBeNull();
});

it('memerlukan persetujuan pemilik akun sebelum email pribadi dapat digunakan', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($owner)->from(route('profile.edit'))->post(route('recovery.store'), [
        'current_password' => 'password',
        'recovery_email' => 'pribadi@example.test',
    ])->assertSessionHasNoErrors()->assertSessionHas('recovery_status');

    $url = '';
    Notification::assertSentOnDemand(AccountLinkNotification::class, function ($notification, $channels, $notifiable) use (&$url) {
        $url = $notification->url;

        return $notifiable->routes['mail'] === 'pribadi@example.test';
    });

    $this->actingAs($other)->post($url)->assertRedirect(route('profile.edit'));
    $this->actingAs($owner)->get($url)->assertOk();
    expect($owner->refresh()->recovery_email_verified_at)->toBeNull();
    $this->post($url)->assertRedirect(route('profile.edit'));
    expect($owner->refresh()->recovery_email_verified_at)->not->toBeNull();
    $this->assertDatabaseCount('account_email_links', 0);

    $this->delete(route('recovery.destroy'), ['current_password' => 'password'])->assertSessionHasNoErrors();
    expect($owner->refresh()->recovery_email)->toBeNull()
        ->and($owner->recovery_email_verified_at)->toBeNull();
});

it('menolak email utama atau email pemulihan yang sudah terdaftar', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create(['recovery_email' => 'pribadi@example.test']);
    $this->actingAs($owner);

    foreach ([$owner->email, $other->email, 'pribadi@example.test'] as $address) {
        $this->post(route('recovery.store'), [
            'current_password' => 'password',
            'recovery_email' => $address,
        ])->assertSessionHasErrors('recovery_email');
    }

    Notification::assertNothingSent();
});
