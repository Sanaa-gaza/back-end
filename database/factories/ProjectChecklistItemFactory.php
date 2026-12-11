<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectChecklistItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProjectChecklistItem> */
class ProjectChecklistItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'phase' => 'start',
            'item_key' => 'team_attendance',
            'checked_at' => now(),
            'checked_by' => fn (array $a) => Project::find($a['project_id'])->institution->user_id,
        ];
    }
}
