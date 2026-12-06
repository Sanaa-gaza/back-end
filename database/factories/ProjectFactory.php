<?php

namespace Database\Factories;

use App\Models\Offer;
use App\Models\Project;
use App\Models\Tender;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds a consistent award: an awarded tender, its accepted offer, and the project
 * linking the tender's institution with the offer's provider.
 *
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'offer_id' => Offer::factory()->accepted()->for(Tender::factory()->awarded(), 'tender'),
            'tender_id' => fn (array $a) => Offer::find($a['offer_id'])->tender_id,
            'institution_id' => fn (array $a) => Tender::find($a['tender_id'])->institution_id,
            'provider_id' => fn (array $a) => Offer::find($a['offer_id'])->provider_id,
            'title' => fn (array $a) => Tender::find($a['tender_id'])->title,
            'contract_value' => fn (array $a) => Offer::find($a['offer_id'])->total_price,
            'duration_days' => fn (array $a) => Offer::find($a['offer_id'])->execution_duration_days,
            'status' => 'pending',
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(fn (Project $project) => $project->assignReferenceNumber());
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => 'pending']);
    }

    public function executing(): static
    {
        return $this->state(fn (array $a) => [
            'status' => 'executing',
            'started_at' => now()->subDays(15),
            'expected_end_date' => now()->addDays(60)->toDateString(),
        ]);
    }

    public function delivery(): static
    {
        return $this->state(fn () => [
            'status' => 'delivery',
            'started_at' => now()->subDays(90),
            'expected_end_date' => now()->addDays(3)->toDateString(),
        ]);
    }

    /** Also marks the tender completed, as approving the handover does. */
    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => 'completed',
            'started_at' => now()->subDays(120),
            'expected_end_date' => now()->subDays(10)->toDateString(),
            'completed_at' => now()->subDays(5),
        ])->afterCreating(function (Project $project) {
            $project->tender->update(['status' => 'completed', 'completed_at' => $project->completed_at]);
        });
    }
}
