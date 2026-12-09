<?php

namespace App\Http\Controllers\Institution;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institution\ListOffersRequest;
use App\Http\Requests\Institution\ListTenderOffersRequest;
use App\Http\Resources\ApplicantCardResource;
use App\Http\Resources\OfferListResource;
use App\Http\Resources\ProviderSummaryResource;
use App\Models\Offer;
use App\Models\Tender;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Offer lists for the institution (S3-06). Withdrawn offers never appear:
 * the provider took them back. Listing does not change an offer's status —
 * opening its details does (S3-07).
 */
class OfferController extends Controller
{
    use ApiResponse;

    private const PER_PAGE = 15;

    private const APPLICANTS_PER_PAGE = 20;

    /** "العروض" (14.png): every offer on the institution's tenders. */
    public function index(ListOffersRequest $request): JsonResponse
    {
        $institution = $request->user()->institution;

        if (! $institution) {
            return $this->error('لا يوجد ملف مؤسسة مرتبط بهذا الحساب.', [], 404);
        }

        $base = Offer::query()
            ->whereIn('offers.tender_id', $institution->tenders()->select('id'))
            ->where('offers.status', '!=', 'withdrawn');

        if ($request->filled('search')) {
            $term = '%'.addcslashes($request->validated('search'), '%_\\').'%';
            $base->where(fn ($q) => $q
                ->whereHas('tender', fn ($t) => $t->where('title', 'like', $term)->orWhere('reference_number', 'like', $term))
                ->orWhereHas('provider', fn ($p) => $p->where('full_name', 'like', $term)));
        }

        if ($request->filled('status')) {
            $base->where('offers.status', $request->validated('status'));
        }

        // Tab counts follow search and status, but ignore the selected tab.
        $byTenderStatus = (clone $base)->toBase()
            ->join('tenders', 'tenders.id', '=', 'offers.tender_id')
            ->selectRaw('tenders.status as tender_status, count(*) as total')
            ->groupBy('tenders.status')
            ->pluck('total', 'tender_status');

        $counts = ['all' => (int) $byTenderStatus->sum()];
        foreach (ListOffersRequest::STAGES as $stage => $tenderStatuses) {
            $counts[$stage] = (int) $byTenderStatus->only($tenderStatuses)->sum();
        }

        $stage = $request->validated('stage');
        $paginator = (clone $base)
            ->when($stage, fn ($q) => $q->whereHas('tender', fn ($t) => $t->whereIn('status', ListOffersRequest::STAGES[$stage])))
            ->with([
                'provider',
                'tender' => fn ($q) => $q->withCount(['offers as applicants_count' => fn ($o) => $o->where('status', '!=', 'withdrawn')]),
            ])
            ->orderByDesc('offers.submitted_at')
            ->orderByDesc('offers.id')
            ->paginate(self::PER_PAGE);

        return $this->success([
            'offers' => OfferListResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'counts' => $counts,
            ],
        ]);
    }

    /** "المتقدمون" (15.png): applicants of one tender. */
    public function forTender(ListTenderOffersRequest $request, Tender $tender): JsonResponse
    {
        Gate::authorize('view', $tender);

        $base = $tender->offers()->where('status', '!=', 'withdrawn');

        $byStatus = (clone $base)->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = ['all' => (int) $byStatus->sum()];
        foreach (ListOffersRequest::OFFER_STATUSES as $status) {
            $statusCounts[$status] = (int) ($byStatus[$status] ?? 0);
        }

        [$column, $direction] = ListTenderOffersRequest::SORTS[$request->validated('sort') ?? 'newest'];

        $paginator = (clone $base)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->validated('status')))
            ->with(['provider' => fn ($q) => $q->with(ProviderSummaryResource::RELATIONS)])
            ->orderBy($column, $direction)
            ->orderByDesc('id')
            ->paginate(self::APPLICANTS_PER_PAGE);

        return $this->success([
            'tender' => [
                'id' => $tender->id,
                'title' => $tender->title,
                'reference_number' => $tender->reference_number,
                'status' => $tender->status,
                'applicants_count' => $statusCounts['all'],
                'estimated_budget' => $tender->estimated_budget !== null ? (float) $tender->estimated_budget : null,
                'execution_duration_days' => $tender->execution_duration_days,
                'offers_deadline' => $tender->offers_deadline,
            ],
            'offers' => ApplicantCardResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'status_counts' => $statusCounts,
            ],
        ]);
    }
}
