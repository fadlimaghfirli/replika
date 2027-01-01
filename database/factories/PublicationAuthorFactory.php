<?php

namespace Database\Factories;

use App\Models\PublicationAuthor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublicationAuthor>
 */
class PublicationAuthorFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'publication_id' => PublicationFactory::new(),
            'user_id' => null,
            'name' => fake()->name(),
            'affiliation' => 'Afiliasi Uji',
            'author_order' => 1,
            'is_corresponding' => false,
        ];
    }

    public function internal(User $user): static
    {
        return $this->state([
            'user_id' => $user->id,
            'name' => $user->name,
        ]);
    }
}
