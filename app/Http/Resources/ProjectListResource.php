<?php

namespace App\Http\Resources;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Project card in "المشاريع الجارية" (20.png). Load with ProjectListResource::RELATIONS
 * and ProjectListResource::taskCounts().
 */
class ProjectListResource extends JsonResource
{
    public const RELATIONS = ['provider', 'startRequest', 'handover'];

    /** withCount() / loadCount() argument giving tasks_total_count and tasks_done_count. */
    public static function taskCounts(): array
    {
        return [
            'tasks as tasks_total_count',
            'tasks as tasks_done_count' => fn ($q) => $q->where('status', 'done'),
        ];
    }

    /** Progress comes from tasks, never stored: round(done / total × 100), 0 without tasks. */
    public static function progress(Project $project): array
    {
        $total = (int) $project->tasks_total_count;
        $done = (int) $project->tasks_done_count;

        return [
            'percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
            'done' => $done,
            'total' => $total,
        ];
    }

    /** "مراجعة" instead of "فتح": something from the provider is waiting for the institution. */
    public static function needsReview(Project $project): bool
    {
        return match ($project->status) {
            'pending' => $project->startRequest?->status === 'pending',
            'delivery' => $project->handover?->status === 'pending',
            default => false,
        };
    }

    public function toArray(Request $request): array
    {
        $progress = self::progress($this->resource);

        return [
            'id' => $this->id,
            'reference_number' => $this->reference_number,
            'title' => $this->title,
            'status' => $this->status,
            'provider' => [
                'id' => $this->provider->id,
                'name' => $this->provider->full_name,
                'type' => $this->provider->role,
            ],
            'contract_value' => (float) $this->contract_value,
            'progress_percent' => $progress['percent'],
            'tasks' => ['done' => $progress['done'], 'total' => $progress['total']],
            'started_at' => $this->started_at,
            'expected_end_date' => $this->expected_end_date?->toDateString(),
            'completed_at' => $this->completed_at,
            'needs_review' => self::needsReview($this->resource),
        ];
    }
}
