<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProjectTask> */
class ProjectTaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory()->executing(),
            'title' => fake()->randomElement([
                'استكمال أعمال العزل المائي للسطح',
                'تمديد شبكة الكهرباء للطابق الثاني',
                'فحص جودة الخرسانة وتوثيق النتائج',
                'تركيب النوافذ والأبواب الخارجية',
                'تجهيز الموقع واستلام المعدات',
            ]),
            'assignee_label' => fake()->randomElement(['فريق العزل', 'فريق الكهرباء', 'المهندس المشرف', 'فريق النجارة والألمنيوم']),
            'due_date' => now()->addDays(fake()->numberBetween(3, 30))->toDateString(),
            'status' => 'pending',
        ];
    }

    public function inProgress(): static
    {
        return $this->state(fn () => ['status' => 'in_progress']);
    }

    public function done(): static
    {
        return $this->state(fn () => ['status' => 'done', 'completed_at' => now()->subDays(2)]);
    }
}
