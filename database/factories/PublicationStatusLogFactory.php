<?php

namespace Database\Factories;

use App\Enums\PublicationStatus;
use App\Models\Publication;
use App\Models\PublicationStatusLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublicationStatusLog>
 */
class PublicationStatusLogFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'publication_id' => PublicationFactory::new(),
            'actor_id' => fn (array $attributes): int => Publication::query()->whereKey($attributes['publication_id'])->firstOrFail()->created_by,
            'from_status' => null,
            'to_status' => PublicationStatus::Draft,
            'note' => 'Draft pengujian dibuat.',
            'created_at' => now(),
        ];
    }
}
