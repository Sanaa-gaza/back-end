<?php

namespace App\Http\Resources;

use App\Support\SubscriptionStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Wraps an Institution. Expects `subscriptionActivations` to be loaded for history.
 */
class SubscriptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $status = SubscriptionStatus::for($this->resource);

        return [
            'status' => $status->status(),
            'trial_ends_at' => $this->trial_ends_at,
            'trial_days_total' => (int) config('subscriptions.trial_days'),
            'subscription_ends_at' => $this->subscription_ends_at,
            'days_left' => $status->daysLeft(),
            'can_publish' => $status->canPublish(),
            'publish_blocked_reason' => $status->publishBlockedReason(),
            'published_this_month' => $this->tenders()
                ->where('published_at', '>=', now()->startOfMonth())
                ->count(),
            'history' => $this->whenLoaded('subscriptionActivations', fn () => $this->subscriptionActivations
                ->sortByDesc('created_at')
                ->values()
                ->map(fn ($activation) => [
                    'months' => $activation->months,
                    'starts_at' => $activation->starts_at,
                    'ends_at' => $activation->ends_at,
                    'activated_at' => $activation->created_at,
                ])),
        ];
    }
}
