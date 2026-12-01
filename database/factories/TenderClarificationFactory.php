<?php

namespace Database\Factories;

use App\Models\Tender;
use App\Models\TenderClarification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenderClarification>
 */
class TenderClarificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tender_id' => Tender::factory(),
            'created_by' => fn (array $attributes) => Tender::find($attributes['tender_id'])->institution->user_id,
            'category' => fake()->randomElement(TenderClarification::CATEGORIES),
            'title' => 'توضيح حول '.fake()->words(3, true),
            'body' => fake()->text(400),
        ];
    }
}
