<?php

namespace Database\Factories;

use App\Models\Tender;
use App\Models\TenderBroadcast;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenderBroadcast>
 */
class TenderBroadcastFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tender_id' => Tender::factory(),
            'created_by' => fn (array $attributes) => Tender::find($attributes['tender_id'])->institution->user_id,
            'subject' => 'تنبيه بخصوص العطاء',
            'body' => fake()->text(400),
            'channels' => ['in_app', 'email'],
            'recipients_count' => fake()->numberBetween(1, 20),
        ];
    }
}
