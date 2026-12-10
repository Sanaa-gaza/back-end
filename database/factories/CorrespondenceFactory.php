<?php

namespace Database\Factories;

use App\Models\Correspondence;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default state: a general letter, unread.
 *
 * @extends Factory<Correspondence>
 */
class CorrespondenceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sender_id' => User::factory(),
            'recipient_id' => User::factory(),
            'type' => 'general',
            'subject' => fake()->sentence(6),
            'body' => fake()->paragraph(),
            'status' => 'new',
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(fn (Correspondence $correspondence) => $correspondence->assignReferenceNumber());
    }
}
