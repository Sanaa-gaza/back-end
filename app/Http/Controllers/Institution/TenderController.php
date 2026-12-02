<?php

namespace App\Http\Controllers\Institution;

use App\Actions\Tenders\PublishTender;
use App\Actions\Tenders\TenderTransitions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Institution\ListTendersRequest;
use App\Http\Requests\Institution\PublishTenderRequest;
use App\Http\Requests\Institution\StoreTenderRequest;
use App\Http\Requests\Institution\UpdateTenderRequest;
use App\Http\Resources\TenderListResource;
use App\Http\Resources\TenderResource;
use App\Models\Tender;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class TenderController extends Controller
{
    use ApiResponse;

    private const DRAFT_ONLY = 'هذا الإجراء متاح للمسودات فقط.';

    private const PER_PAGE = 15;

    private function present(Tender $tender): TenderResource
    {
        return TenderResource::full($tender);
    }

    /** Tenders list (7.png): tabs with counts, search, newest activity first. */
    public function index(ListTendersRequest $request): JsonResponse
    {
        $institution = $request->user()->institution;

        if (! $institution) {
            return $this->error('لا يوجد ملف مؤسسة مرتبط بهذا الحساب.', [], 404);
        }

        $base = $institution->tenders();

        if ($request->filled('search')) {
            $term = '%'.addcslashes($request->validated('search'), '%_\\').'%';
            $base->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('reference_number', 'like', $term));
        }

        // Tab counts follow the search but ignore the selected tab.
        $byStatus = (clone $base)->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [
            'all' => (int) $byStatus->sum(),
            'open' => (int) ($byStatus['open'] ?? 0) + (int) ($byStatus['paused'] ?? 0),
            'awarded' => (int) ($byStatus['awarded'] ?? 0),
            'completed' => (int) ($byStatus['completed'] ?? 0),
            'cancelled' => (int) ($byStatus['cancelled'] ?? 0),
            'draft' => (int) ($byStatus['draft'] ?? 0),
        ];

        $tab = $request->validated('status');
        $query = (clone $base)
            ->when($tab === 'open', fn ($q) => $q->whereIn('status', ['open', 'paused']))
            ->when($tab && $tab !== 'open', fn ($q) => $q->where('status', $tab))
            ->with(['category', 'governorate', 'area'])
            ->withCount('offers')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        $paginator = $query->paginate(self::PER_PAGE);

        return $this->success([
            'tenders' => TenderListResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'counts' => $counts,
            ],
        ]);
    }

    public function store(StoreTenderRequest $request): JsonResponse
    {
        $user = $request->user();
        $institution = $user->institution;

        if (! $institution) {
            return $this->error('لا يوجد ملف مؤسسة مرتبط بهذا الحساب.', [], 404);
        }

        $data = $request->validated();

        $tender = DB::transaction(function () use ($institution, $user, $data) {
            $tender = $institution->tenders()->create([
                // "مسؤول العطاء" defaults to the account; editable later.
                'contact_name' => $institution->institution_name,
                'contact_email' => $user->email,
                ...Arr::except($data, ['service_ids']),
                'status' => 'draft',
            ]);

            if (array_key_exists('service_ids', $data)) {
                $tender->services()->sync($data['service_ids'] ?? []);
            }

            return $tender;
        });

        return $this->success(
            $this->present($tender->fresh()),
            'تم حفظ المسودة.',
            201
        );
    }

    public function show(Request $request, Tender $tender): JsonResponse
    {
        Gate::authorize('view', $tender);

        return $this->success($this->present($tender));
    }

    public function update(UpdateTenderRequest $request, Tender $tender, TenderTransitions $transitions): JsonResponse
    {
        Gate::authorize('update', $tender);

        if ($request->isLiveEdit()) {
            $data = $request->validated();
            $tender = $transitions->edit($tender, $request->user(), Arr::except($data, ['reason']), $data['reason']);

            return $this->success($this->present($tender), 'تم حفظ التعديلات.');
        }

        if ($tender->status !== 'draft') {
            return $this->error('لا يمكن تعديل هذه المناقصة في حالتها الحالية.', [], 409);
        }

        $data = $request->validated();

        DB::transaction(function () use ($tender, $data) {
            $tender->update(Arr::except($data, ['service_ids']));

            if (array_key_exists('service_ids', $data)) {
                $tender->services()->sync($data['service_ids'] ?? []);
            }
        });

        return $this->success($this->present($tender->fresh()), 'تم حفظ المسودة.');
    }

    public function destroy(Request $request, Tender $tender): JsonResponse
    {
        Gate::authorize('delete', $tender);

        if ($tender->status !== 'draft') {
            return $this->error(self::DRAFT_ONLY, [], 409);
        }

        // Attachments are polymorphic (no FK cascade): remove rows and files explicitly.
        $paths = $tender->attachments()->pluck('file_path')->all();

        DB::transaction(function () use ($tender) {
            $tender->attachments()->delete();
            $tender->delete();
        });

        Storage::disk('public')->delete($paths);

        return $this->success(null, 'تم حذف المسودة.');
    }

    public function publish(PublishTenderRequest $request, Tender $tender, PublishTender $publisher): JsonResponse
    {
        Gate::authorize('publish', $tender);

        if ($tender->status !== 'draft') {
            return $this->error('هذه المناقصة منشورة مسبقاً.', [], 409);
        }

        $errors = $publisher->errors($tender);

        if ($errors->isNotEmpty()) {
            return $this->error('أكمل الحقول المطلوبة قبل نشر المناقصة.', $errors->toArray(), 422);
        }

        $published = $publisher->handle($tender, $request->user());

        if (! $published) {
            return $this->error('هذه المناقصة منشورة مسبقاً.', [], 409);
        }

        return $this->success($this->present($published), 'تم نشر المناقصة بنجاح.');
    }
}
