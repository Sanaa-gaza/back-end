<?php

namespace Database\Factories;

use App\Models\Institution;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Institution>
 */
class InstitutionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => 'institution']),
            'institution_name' => fake()->company(),
            'commercial_registration_number' => fake()->unique()->numerify('CR-#######'),
            'activity_type' => fake()->randomElement(['إغاثة إنسانية', 'تعليم', 'صحة', 'تنمية مجتمعية']),
            'license_file_path' => 'institutions/licenses/'.fake()->uuid().'.pdf',
            'description' => fake()->text(200),
            'status' => 'pending',
            // Set explicitly (not left to the model's creating hook) because seeders run
            // under WithoutModelEvents, where that hook never fires.
            'trial_ends_at' => now()->addDays(config('subscriptions.trial_days')),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => 'approved',
            'verified_at' => now(),
        ]);
    }

    /** Inside the free month, no paid subscription. */
    public function inTrial(): static
    {
        return $this->state(fn () => [
            'trial_ends_at' => now()->addDays(10),
            'subscription_ends_at' => null,
        ]);
    }

    /** Free month over and never subscribed — cannot publish. */
    public function trialExpired(): static
    {
        return $this->state(fn () => [
            'trial_ends_at' => now()->subDays(5),
            'subscription_ends_at' => null,
        ]);
    }

    /** Free month over, but an admin-activated subscription is running. */
    public function subscribed(): static
    {
        return $this->state(fn () => [
            'trial_ends_at' => now()->subDays(40),
            'subscription_ends_at' => now()->addDays(20),
        ]);
    }
}
