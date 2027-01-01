<?php

namespace Database\Factories;

use App\Models\HkiDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HkiDetail>
 */
class HkiDetailFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'publication_id' => PublicationFactory::new()->hki(),
            'registration_number' => 'UJI-'.fake()->unique()->numerify('##########'),
            'registration_date' => now()->toDateString(),
            'rights_holder' => 'Pemegang Hak Uji',
            'registration_authority' => 'Instansi Uji',
        ];
    }
}
