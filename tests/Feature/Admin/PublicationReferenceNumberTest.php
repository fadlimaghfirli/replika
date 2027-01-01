<?php

use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Validation\ValidationException;

it('membuat nomor permohonan dengan prefix acak sesuai jenis', function (PublicationType $type, string $prefix) {
    $admin = User::factory()->withRole(UserRole::Admin)->create();

    $first = Publication::factory()->for($admin, 'creator')->create(['type' => $type]);
    $second = Publication::factory()->for($admin, 'creator')->create(['type' => $type]);

    expect($first->reference_number)->toMatch('/^'.$prefix.'[0-9]{8}$/')
        ->and($second->reference_number)->toMatch('/^'.$prefix.'[0-9]{8}$/')
        ->and($first->reference_number)->not->toBe($second->reference_number);

    $this->assertDatabaseHas('publications', [
        'id' => $first->id,
        'reference_number' => $first->reference_number,
    ]);
})->with([
    'artikel' => [PublicationType::Article, 'art'],
    'buku' => [PublicationType::Book, 'buk'],
    'hki' => [PublicationType::Hki, 'hki'],
]);

it('tidak menggunakan kembali nomor permohonan milik draft yang telah diarsipkan', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();

    $archived = Publication::factory()->for($admin, 'creator')->create([
        'type' => PublicationType::Article,
    ]);
    $referenceNumber = $archived->reference_number;
    $archived->delete();

    $new = Publication::factory()->for($admin, 'creator')->create([
        'type' => PublicationType::Article,
    ]);

    expect($new->reference_number)->not->toBe($referenceNumber);
});

it('menjaga nomor permohonan agar tidak berubah setelah draft dibuat', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = Publication::factory()->for($admin, 'creator')->create([
        'type' => PublicationType::Hki,
    ]);

    expect(fn () => $publication->forceFill([
        'reference_number' => 'hki12345678',
    ])->save())->toThrow(ValidationException::class);
});
