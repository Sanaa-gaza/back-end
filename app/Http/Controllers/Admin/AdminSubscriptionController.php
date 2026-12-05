<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ActivateSubscriptionRequest;
use App\Http\Resources\SubscriptionResource;
use App\Models\Institution;
use App\Notifications\SubscriptionActivated;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AdminSubscriptionController extends Controller
{
    use ApiResponse;

    /**
     * Manual activation while in-platform payment is postponed (S3-22): the
     * institution pays outside the platform and an admin records it here.
     * Extends from whichever is later — now or the current end — so renewing
     * early never loses days.
     */
    public function store(ActivateSubscriptionRequest $request, Institution $institution): JsonResponse
    {
        $months = (int) $request->validated('months');

        DB::transaction(function () use ($request, $institution, $months) {
            $institution = Institution::whereKey($institution->id)->lockForUpdate()->first();

            $currentEnd = $institution->subscription_ends_at;
            $startsAt = $currentEnd?->isFuture() ? $currentEnd : now();
            $endsAt = $startsAt->copy()->addMonths($months);

            $institution->forceFill(['subscription_ends_at' => $endsAt])->save();

            $institution->subscriptionActivations()->create([
                'admin_id' => $request->user()->id,
                'months' => $months,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'note' => $request->validated('note'),
            ]);
        });

        $institution->refresh()->load('subscriptionActivations');

        $institution->user?->notify(new SubscriptionActivated($institution->subscription_ends_at));

        return $this->success(
            new SubscriptionResource($institution),
            'تم تفعيل الاشتراك حتى '.$institution->subscription_ends_at->format('Y-m-d').'.'
        );
    }
}
