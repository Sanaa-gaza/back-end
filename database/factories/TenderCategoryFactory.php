<?php

namespace Database\Factories;

use App\Models\TenderCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenderCategory>
 */
class TenderCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(2),
            'name' => fake()->words(2, true),
            'is_active' => true,
        ];
    }
}
