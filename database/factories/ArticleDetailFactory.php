<?php

namespace Database\Factories;

use App\Models\ArticleDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArticleDetail>
 */
class ArticleDetailFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'publication_id' => PublicationFactory::new()->article(),
            'journal_name' => 'Jurnal Uji '.fake()->unique()->word(),
            'publication_date' => now()->toDateString(),
        ];
    }
}
