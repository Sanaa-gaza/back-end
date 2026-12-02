<?php

namespace App\Http\Middleware;

use App\Support\SubscriptionStatus;
use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Institutions only: requires the free trial or an active subscription (S3-22).
 * Place after role:institution and approved.account.
 */
class EnsureActiveSubscription
{
    use ApiResponse;

    public function handle(Request $request, Closure $next): Response
    {
        $institution = $request->user()?->institution;

        if (! $institution || ! SubscriptionStatus::for($institution)->hasAccess()) {
            return $this->error(
                'انتهى شهرك المجاني. تواصل مع الإدارة لتفعيل الاشتراك حتى تتمكن من نشر مناقصات جديدة.',
                [],
                403,
                'subscription_required'
            );
        }

        return $next($request);
    }
}
