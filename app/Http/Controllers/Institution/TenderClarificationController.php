<?php

namespace App\Http\Controllers\Institution;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institution\StoreTenderClarificationRequest;
use App\Http\Resources\TenderClarificationResource;
use App\Models\Tender;
use App\Notifications\TenderClarificationAdded;
use App\Support\ActivityLogger;
use App\Support\TenderRules;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;

/**
 * "إضافة توضيح للعطاء" (S3-05, 12.png). Clarifications cannot be edited or
 * deleted once published, so there is no update or destroy.
 */
class TenderClarificationController extends Controller
{
    use ApiResponse;

    public function index(Request $request, Tender $tender): JsonResponse
    {
        Gate::authorize('view', $tender);

        $clarifications = $tender->clarifications()
            ->with('author')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return $this->success(['clarifications' => TenderClarificationResource::collection($clarifications)]);
    }

    public function store(StoreTenderClarificationRequest $request, Tender $tender): JsonResponse
    {
        Gate::authorize('update', $tender);

        if (! in_array($tender->status, TenderRules::COMMUNICATION_STATUSES, true)) {
            return $this->error('يمكن إضافة توضيح على المناقصات المفتوحة أو الموقوفة فقط.', [], 409);
        }

        $user = $request->user();

        // Saved even with no applicants yet: it is part of the tender page, and later applicants read it there.
        $clarification = $tender->clarifications()->create([
            'created_by' => $user->id,
            ...$request->safe()->only(['category', 'title', 'body']),
        ]);

        Notification::send(TenderRules::applicants($tender), new TenderClarificationAdded($tender, $clarification));

        ActivityLogger::log($tender, $user, 'clarification.added', 'أُضيف توضيح: '.$clarification->title, [
            'clarification_id' => $clarification->id,
            'category' => $clarification->category,
        ]);

        return $this->success(
            new TenderClarificationResource($clarification->load('author')),
            'تم نشر التوضيح.',
            201
        );
    }
}
