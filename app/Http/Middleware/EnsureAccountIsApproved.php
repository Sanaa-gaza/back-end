<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks craftsmen, institutions and contractors whose role record is not yet
 * admin-approved. Applied per route (Sprint 3: tender publishing only) — approval
 * is not a general gate (see senaa-business-rules).
 *
 * Answers directly instead of throwing, because the exception handler replaces
 * every 403 with a generic message and the frontend needs the `code`.
 */
class EnsureAccountIsApproved
{
    use ApiResponse;

    private const ROLE_RELATIONS = ['craftsman', 'institution', 'contractor'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (in_array($user?->role, self::ROLE_RELATIONS, true)
            && $user->{$user->role}?->status !== 'approved') {
            return $this->error(
                'حسابك قيد التوثيق. لا يمكنك تنفيذ هذا الإجراء حتى تعتمد الإدارة حسابك.',
                [],
                403,
                'account_not_approved'
            );
        }

        return $next($request);
    }
}
