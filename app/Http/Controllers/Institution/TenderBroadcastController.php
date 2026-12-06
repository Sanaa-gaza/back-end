<?php

namespace App\Http\Controllers\Institution;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institution\StoreTenderBroadcastRequest;
use App\Jobs\SendTenderBroadcastEmails;
use App\Models\Tender;
use App\Notifications\TenderBroadcastReceived;
use App\Support\ActivityLogger;
use App\Support\TenderRules;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

/** "رسالة للمتقدمين" (S3-05, 11.png). */
class TenderBroadcastController extends Controller
{
    use ApiResponse;

    /** Protects the Brevo quota: broadcasts per user per hour. */
    public const MAX_PER_HOUR = 10;

    public function store(StoreTenderBroadcastRequest $request, Tender $tender): JsonResponse
    {
        Gate::authorize('update', $tender);

        if (! in_array($tender->status, TenderRules::COMMUNICATION_STATUSES, true)) {
            return $this->error('يمكن مراسلة المتقدمين على المناقصات المفتوحة أو الموقوفة فقط.', [], 409);
        }

        $user = $request->user();
        $limiterKey = 'tender-broadcasts:'.$user->id;

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_PER_HOUR)) {
            $minutes = (int) ceil(RateLimiter::availableIn($limiterKey) / 60);

            return $this->error("تجاوزت الحد المسموح من الرسائل. حاول مرة أخرى بعد {$minutes} دقيقة.", [], 429);
        }

        $recipients = TenderRules::applicants($tender);

        if ($recipients->isEmpty()) {
            return $this->error('لا يوجد متقدمون لإرسال الرسالة.', [], 422);
        }

        $data = $request->validated();
        $channels = array_values(array_unique($data['channels']));

        $broadcast = $tender->broadcasts()->create([
            'created_by' => $user->id,
            'subject' => $data['subject'],
            'body' => $data['body'],
            'channels' => $channels,
            'recipients_count' => $recipients->count(),
        ]);

        RateLimiter::hit($limiterKey, 3600);

        if (in_array('in_app', $channels, true)) {
            Notification::send($recipients, new TenderBroadcastReceived($broadcast));
        }

        if (in_array('email', $channels, true)) {
            SendTenderBroadcastEmails::dispatchAfterResponse($broadcast, $recipients->modelKeys());
        }

        ActivityLogger::log($tender, $user, 'broadcast.sent', 'تم إرسال رسالة للمتقدمين: '.$broadcast->subject, [
            'broadcast_id' => $broadcast->id,
            'channels' => $channels,
            'recipients_count' => $broadcast->recipients_count,
        ]);

        return $this->success([
            'id' => $broadcast->id,
            'subject' => $broadcast->subject,
            'body' => $broadcast->body,
            'channels' => $broadcast->channels,
            'recipients_count' => $broadcast->recipients_count,
            'created_at' => $broadcast->created_at,
        ], 'تم إرسال الرسالة إلى '.$broadcast->recipients_count.' متقدم.', 201);
    }
}
