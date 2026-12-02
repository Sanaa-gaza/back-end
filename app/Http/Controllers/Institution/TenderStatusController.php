<?php

namespace App\Http\Controllers\Institution;

use App\Actions\Tenders\TenderTransitions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Institution\CancelTenderRequest;
use App\Http\Requests\Institution\ExtendTenderDeadlineRequest;
use App\Http\Resources\TenderResource;
use App\Models\Tender;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** S3-04: extend, pause, resume, cancel. Wrong status → 409 (InvalidTenderTransition). */
class TenderStatusController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly TenderTransitions $transitions) {}

    public function extendDeadline(ExtendTenderDeadlineRequest $request, Tender $tender): JsonResponse
    {
        Gate::authorize('update', $tender);

        $tender = $this->transitions->extendDeadline($tender, $request->user(), $request->date('offers_deadline'));

        return $this->success(TenderResource::full($tender), 'تم تمديد الموعد النهائي.');
    }

    public function pause(Request $request, Tender $tender): JsonResponse
    {
        Gate::authorize('update', $tender);

        $tender = $this->transitions->pause($tender, $request->user());

        return $this->success(TenderResource::full($tender), 'تم إيقاف استقبال العروض مؤقتاً.');
    }

    public function resume(Request $request, Tender $tender): JsonResponse
    {
        Gate::authorize('update', $tender);

        $tender = $this->transitions->resume($tender, $request->user());

        return $this->success(TenderResource::full($tender), 'تم استئناف استقبال العروض.');
    }

    public function cancel(CancelTenderRequest $request, Tender $tender): JsonResponse
    {
        Gate::authorize('update', $tender);

        $tender = $this->transitions->cancel($tender, $request->user(), $request->validated('reason'));

        return $this->success(TenderResource::full($tender), 'تم إلغاء المناقصة.');
    }
}
