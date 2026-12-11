<?php

namespace App\Http\Resources;

use App\Actions\Projects\ProjectChecklist;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Project page as the institution sees it (21.png). Build it with
 * ProjectResource::full() so every endpoint returns the same shape.
 */
class ProjectResource extends JsonResource
{
    public static function full(Project $project): self
    {
        $project->load([
            'tender.category',
            'tender.governorate',
            'tender.area',
            'offer',
            'startRequest',
            'handover',
            'checklistItems.checker',
            'provider' => fn ($q) => $q->with(ProviderSummaryResource::RELATIONS),
        ])->loadCount(ProjectListResource::taskCounts());

        return new self($project);
    }

    /**
     * The 4-step stepper. The project is born when the offer is accepted, so
     * "accepted" is always done.
     */
    private function stages(): array
    {
        $handoverSubmitted = in_array($this->status, ['delivery', 'completed'], true);

        $stages = [
            ['key' => 'accepted', 'done' => true, 'date' => $this->offer->decided_at ?? $this->created_at],
            ['key' => 'started', 'done' => $this->started_at !== null, 'date' => $this->started_at],
            ['key' => 'executing', 'done' => $handoverSubmitted, 'date' => $handoverSubmitted ? $this->handover?->submitted_at : null],
            ['key' => 'delivered', 'done' => $this->completed_at !== null, 'date' => $this->completed_at],
        ];

        return $stages;
    }

    public function toArray(Request $request): array
    {
        $progress = ProjectListResource::progress($this->resource);
        $stages = $this->stages();
        $current = collect($stages)->firstWhere('done', false)['key'] ?? 'delivered';
        $startRequest = $this->startRequest;
        $tender = $this->tender;

        return [
            'id' => $this->id,
            'reference_number' => $this->reference_number,
            'title' => $this->title,
            'status' => $this->status,
            'tender' => [
                'id' => $tender->id,
                'title' => $tender->title,
                'reference_number' => $tender->reference_number,
            ],
            'category' => $tender->category ? ['id' => $tender->category->id, 'name' => $tender->category->name] : null,
            'governorate' => $tender->governorate ? ['id' => $tender->governorate->id, 'name' => $tender->governorate->name] : null,
            'area' => $tender->area ? ['id' => $tender->area->id, 'name' => $tender->area->name] : null,
            'contract_value' => (float) $this->contract_value,
            'duration_days' => $this->duration_days,
            'started_at' => $this->started_at,
            'expected_end_date' => $this->expected_end_date?->toDateString(),
            'completed_at' => $this->completed_at,
            'progress_percent' => $progress['percent'],
            'tasks' => ['done' => $progress['done'], 'total' => $progress['total']],
            'stages' => $stages,
            'current_stage' => $current,
            'needs_review' => ProjectListResource::needsReview($this->resource),
            // "طلب جديد من مقدّم الخدمة" card and the side card's proposed start date.
            'start_request' => $startRequest ? [
                'id' => $startRequest->id,
                'reference_number' => $startRequest->reference_number,
                'status' => $startRequest->status,
                'proposed_start_date' => $startRequest->proposed_start_date?->toDateString(),
                'submitted_at' => $startRequest->submitted_at,
                'response_due_at' => $startRequest->response_due_at,
            ] : null,
            'start_checklist' => ProjectChecklist::present($this->resource, 'start'),
            'provider' => (new ProviderSummaryResource($this->provider))->toArray($request),
            'created_at' => $this->created_at,
        ];
    }
}
