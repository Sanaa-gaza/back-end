<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectStartRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProjectStartRequest> */
class ProjectStartRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'message' => 'نرجو اعتماد بدء التنفيذ، الفريق والمعدات جاهزة في الموقع.',
            'proposed_start_date' => now()->addDays(5)->toDateString(),
            'status' => 'pending',
            'submitted_at' => now()->subDay(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(fn (ProjectStartRequest $request) => $request->assignReferenceNumber());
    }

    public function approved(): static
    {
        return $this->state(fn () => ['status' => 'approved', 'decided_at' => now()->subHours(3)]);
    }

    public function changesRequested(): static
    {
        return $this->state(fn () => [
            'status' => 'changes_requested',
            'missing_items' => ['team_certificates'],
            'decision_note' => 'يرجى إرفاق شهادات الفريق.',
            'response_due_at' => now()->addDays(2),
            'decided_at' => now()->subHours(3),
        ]);
    }
}
