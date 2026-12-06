<?php

namespace Database\Factories;

use App\Models\Offer;
use App\Models\OfferPriceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Standalone use breaks the "items sum to total_price" rule — prefer OfferFactory::withItems().
 *
 * @extends Factory<OfferPriceItem>
 */
class OfferPriceItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'offer_id' => Offer::factory(),
            'description' => fake()->words(3, true),
            'amount' => fake()->numberBetween(1, 50) * 1000,
            'sort_order' => 1,
        ];
    }
}
