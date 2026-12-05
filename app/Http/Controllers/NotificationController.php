<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListNotificationsRequest;
use App\Http\Resources\NotificationResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The bell (Sprint 3 spec, S3-15). Shared by every role, so it lives outside
 * /institution. Users only ever reach their own notifications: every query
 * starts from $request->user()->notifications().
 */
class NotificationController extends Controller
{
    use ApiResponse;

    private const PER_PAGE = 20;

    public function index(ListNotificationsRequest $request): JsonResponse
    {
        $user = $request->user();

        $paginator = $user->notifications()
            ->when($request->validated('category'), fn ($q, $category) => $q->where('data->category', $category))
            ->paginate(self::PER_PAGE);

        return $this->success([
            'notifications' => NotificationResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'unread_count' => $user->unreadNotifications()->count(),
            ],
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return $this->success(['unread_count' => $request->user()->unreadNotifications()->count()]);
    }

    public function markRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->first();

        if (! $notification) {
            return $this->error('الإشعار غير موجود.', [], 404);
        }

        $notification->markAsRead();

        return $this->success(new NotificationResource($notification), 'تم تعيين الإشعار كمقروء.');
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $this->success(['unread_count' => 0], 'تم تعيين كل الإشعارات كمقروءة.');
    }
}
