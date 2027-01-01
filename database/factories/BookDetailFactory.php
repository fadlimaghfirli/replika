<?php

namespace Database\Factories;

use App\Models\BookDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookDetail>
 */
class BookDetailFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'publication_id' => PublicationFactory::new()->book(),
            'publisher' => 'Penerbit Uji',
            'language' => 'Indonesia',
            'page_count' => fake()->numberBetween(50, 300),
            'publication_date' => now()->toDateString(),
        ];
    }
}
