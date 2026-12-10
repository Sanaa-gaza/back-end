<?php

namespace App\Http\Controllers\Institution;

use App\Actions\Offers\OfferDecisions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Institution\AcceptOfferRequest;
use App\Http\Requests\Institution\RejectOfferRequest;
use App\Http\Requests\Institution\StoreClarificationRequestRequest;
use App\Http\Requests\Institution\UpdateOfferNoteRequest;
use App\Http\Resources\OfferResource;
use App\Models\Offer;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Offer details and the institution's decisions (S3-07). Withdrawn offers
 * answer 404: the provider took them back. Wrong status → 409.
 */
class OfferReviewController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly OfferDecisions $decisions) {}

    private function authorizeOffer(string $ability, Offer $offer): ?JsonResponse
    {
        Gate::authorize($ability, $offer);

        return $offer->status === 'withdrawn'
            ? $this->error('العرض غير موجود.', [], 404)
            : null;
    }

    public function show(Request $request, Offer $offer): JsonResponse
    {
        if ($denied = $this->authorizeOffer('view', $offer)) {
            return $denied;
        }

        return $this->success(OfferResource::full($this->decisions->markReviewed($offer)));
    }

    public function updateNote(UpdateOfferNoteRequest $request, Offer $offer): JsonResponse
    {
        if ($denied = $this->authorizeOffer('update', $offer)) {
            return $denied;
        }

        $note = $request->validated('internal_note');
        $offer->forceFill(['internal_note' => $note === '' ? null : $note])->save();

        return $this->success(['internal_note' => $offer->internal_note], 'تم حفظ الملاحظة.');
    }

    public function shortlist(Request $request, Offer $offer): JsonResponse
    {
        if ($denied = $this->authorizeOffer('update', $offer)) {
            return $denied;
        }

        $offer = $this->decisions->shortlist($offer, $request->user());

        return $this->success(OfferResource::full($offer), 'تمت إضافة العرض إلى القائمة المختصرة.');
    }

    public function unshortlist(Request $request, Offer $offer): JsonResponse
    {
        if ($denied = $this->authorizeOffer('update', $offer)) {
            return $denied;
        }

        $offer = $this->decisions->unshortlist($offer, $request->user());

        return $this->success(OfferResource::full($offer), 'تمت إزالة العرض من القائمة المختصرة.');
    }

    public function reject(RejectOfferRequest $request, Offer $offer): JsonResponse
    {
        if ($denied = $this->authorizeOffer('update', $offer)) {
            return $denied;
        }

        $offer = $this->decisions->reject($offer, $request->user(), $request->validated('reason'));

        return $this->success(OfferResource::full($offer), 'تم استبعاد العرض.');
    }

    public function accept(AcceptOfferRequest $request, Offer $offer): JsonResponse
    {
        if ($denied = $this->authorizeOffer('update', $offer)) {
            return $denied;
        }

        $offer = $this->decisions->accept($offer, $request->user());

        return $this->success(OfferResource::full($offer), 'تم قبول العرض وترسية المناقصة. تم إنشاء المشروع.');
    }

    public function requestClarification(StoreClarificationRequestRequest $request, Offer $offer): JsonResponse
    {
        if ($denied = $this->authorizeOffer('update', $offer)) {
            return $denied;
        }

        $letter = $this->decisions->requestClarification(
            $offer,
            $request->user(),
            $request->validated('subject'),
            $request->validated('body')
        );

        return $this->success([
            'id' => $letter->id,
            'reference_number' => $letter->reference_number,
            'type' => $letter->type,
            'subject' => $letter->subject,
            'body' => $letter->body,
            'status' => $letter->status,
            'offer_id' => $letter->offer_id,
            'created_at' => $letter->created_at,
        ], 'تم إرسال طلب التوضيح.', 201);
    }
}
