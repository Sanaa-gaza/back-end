<?php

namespace Database\Factories;

use App\Models\Offer;
use App\Models\OfferTechnicalItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OfferTechnicalItem>
 */
class OfferTechnicalItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'offer_id' => Offer::factory(),
            'title' => fake()->words(3, true),
            'description' => fake()->text(200),
            'sort_order' => 1,
        ];
    }
}
