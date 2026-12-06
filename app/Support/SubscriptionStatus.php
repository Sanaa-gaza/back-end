<?php

namespace App\Support;

use App\Models\Institution;
use Illuminate\Support\Carbon;

/**
 * The single source of truth for an institution's subscription state and whether
 * it may publish a new tender (Sprint 3 spec, S3-22). Used by the publish
 * middleware, the subscription endpoint and the dashboard — never re-implement it.
 */
class SubscriptionStatus
{
    public const ACTIVE = 'active';

    public const TRIAL = 'trial';

    public const EXPIRED = 'expired';

    public function __construct(private readonly Institution $institution) {}

    public static function for(Institution $institution): self
    {
        return new self($institution);
    }

    public function status(): string
    {
        if ($this->institution->subscription_ends_at?->isFuture()) {
            return self::ACTIVE;
        }

        if ($this->institution->trial_ends_at?->isFuture()) {
            return self::TRIAL;
        }

        return self::EXPIRED;
    }

    /** End of whatever currently grants access, or null when expired. */
    public function accessEndsAt(): ?Carbon
    {
        return match ($this->status()) {
            self::ACTIVE => $this->institution->subscription_ends_at,
            self::TRIAL => $this->institution->trial_ends_at,
            default => null,
        };
    }

    /** Whole days left, rounded up — so "ends in 3 hours" still shows 1 day. */
    public function daysLeft(): int
    {
        $endsAt = $this->accessEndsAt();

        return $endsAt ? (int) ceil(now()->diffInSeconds($endsAt) / 86400) : 0;
    }

    public function hasAccess(): bool
    {
        return $this->status() !== self::EXPIRED;
    }

    public function isApproved(): bool
    {
        return $this->institution->status === 'approved';
    }

    /**
     * Why publishing is blocked, in the same codes the publish middleware returns,
     * or null when the institution may publish. Verification is checked first.
     */
    public function publishBlockedReason(): ?string
    {
        if (! $this->isApproved()) {
            return 'account_not_approved';
        }

        if (! $this->hasAccess()) {
            return 'subscription_required';
        }

        return null;
    }

    public function canPublish(): bool
    {
        return $this->publishBlockedReason() === null;
    }
}
