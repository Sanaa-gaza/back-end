<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectHandover;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProjectHandover> */
class ProjectHandoverFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory()->delivery(),
            'status' => 'pending',
            'final_payment_amount' => 32400,
            'submitted_at' => now()->subDay(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => ['status' => 'approved', 'decided_at' => now()->subHours(3)]);
    }

    public function changesRequested(): static
    {
        return $this->state(fn () => [
            'status' => 'changes_requested',
            'decision_note' => 'يرجى استكمال مخططات ما بعد التنفيذ.',
            'decided_at' => now()->subHours(3),
        ]);
    }
}
