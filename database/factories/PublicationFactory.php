<?php

namespace Database\Factories;

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Models\Publication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Publication>
 */
class PublicationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => PublicationType::Article,
            'created_by' => UserFactory::new(),
            'submitted_for' => null,
            'status' => PublicationStatus::Draft,
            'current_step' => 1,
        ];
    }

    public function article(): static
    {
        return $this->state(['type' => PublicationType::Article]);
    }

    public function book(): static
    {
        return $this->state(['type' => PublicationType::Book]);
    }

    public function hki(): static
    {
        return $this->state(['type' => PublicationType::Hki]);
    }

    public function withInformation(): static
    {
        return $this->state(fn (): array => [
            'title' => fake()->sentence(6),
            'abstract' => fake()->paragraph(),
            'keywords' => ['informatika', 'pendidikan'],
            'publication_year' => now()->year,
        ]);
    }
}
