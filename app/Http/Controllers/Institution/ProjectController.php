<?php

namespace App\Http\Controllers\Institution;

use App\Actions\Projects\ProjectChecklist;
use App\Http\Controllers\Controller;
use App\Http\Requests\Institution\ListProjectsRequest;
use App\Http\Requests\Institution\UpdateChecklistItemRequest;
use App\Http\Resources\ProjectListResource;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/** "المشاريع الجارية" (S3-09) and the project page with its start checklist (S3-10). */
class ProjectController extends Controller
{
    use ApiResponse;

    private const PER_PAGE = 15;

    public function index(ListProjectsRequest $request): JsonResponse
    {
        $institution = $request->user()->institution;

        if (! $institution) {
            return $this->error('لا يوجد ملف مؤسسة مرتبط بهذا الحساب.', [], 404);
        }

        $base = Project::query()->where('institution_id', $institution->id);

        if ($request->filled('search')) {
            $term = '%'.addcslashes($request->validated('search'), '%_\\').'%';
            $base->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('reference_number', 'like', $term));
        }

        // Tab counts follow the search, but ignore the selected tab.
        $byStatus = (clone $base)->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = ['all' => (int) $byStatus->sum()];
        foreach (ListProjectsRequest::TABS as $tab => $statuses) {
            $counts[$tab] = (int) $byStatus->only($statuses)->sum();
        }

        $tab = $request->validated('status');
        $paginator = (clone $base)
            ->when($tab, fn ($q) => $q->whereIn('status', ListProjectsRequest::TABS[$tab]))
            ->with(ProjectListResource::RELATIONS)
            ->withCount(ProjectListResource::taskCounts())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return $this->success([
            'projects' => ProjectListResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'counts' => $counts,
            ],
        ]);
    }

    public function show(Project $project): JsonResponse
    {
        Gate::authorize('view', $project);

        return $this->success(ProjectResource::full($project));
    }

    /** PUT /projects/{project}/checklist/{item} — one item of the start or handover checklist. */
    public function updateChecklist(UpdateChecklistItemRequest $request, Project $project, string $item, ProjectChecklist $checklist): JsonResponse
    {
        Gate::authorize('update', $project);

        $phase = ProjectChecklist::phaseOf($item);

        if ($phase === null) {
            return $this->error('بند قائمة التحقق غير موجود.', [], 404);
        }

        $checklist->set($project, $phase, $item, $request->boolean('checked'), $request->user());

        $project->load('checklistItems.checker');

        return $this->success([
            'phase' => $phase,
            'checklist' => ProjectChecklist::present($project, $phase),
        ], 'تم تحديث قائمة التحقق.');
    }
}
