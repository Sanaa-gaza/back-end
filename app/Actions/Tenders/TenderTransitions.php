<?php

namespace App\Actions\Tenders;

use App\Exceptions\InvalidTenderTransition;
use App\Models\Tender;
use App\Models\User;
use App\Notifications\TenderCancelled;
use App\Notifications\TenderDeadlineExtended;
use App\Support\ActivityLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Status changes on a published tender (Sprint 3 spec, S3-04). Each one locks
 * the row, re-checks the status under the lock, and writes an activity line.
 */
class TenderTransitions
{
    private const EDITABLE_WHILE_LIVE = ['open', 'paused'];

    /**
     * @param  array<string, mixed>  $changes  already validated by UpdateTenderRequest
     */
    public function edit(Tender $tender, User $actor, array $changes, string $reason): Tender
    {
        return $this->locked($tender, self::EDITABLE_WHILE_LIVE, 'لا يمكن تعديل هذه المناقصة في حالتها الحالية.', function (Tender $tender) use ($actor, $changes, $reason) {
            $diff = [];

            foreach ($changes as $field => $value) {
                $old = $tender->getAttribute($field);
                $tender->setAttribute($field, $value);

                if ($tender->isDirty($field)) {
                    $diff[$field] = ['old' => $this->plain($old), 'new' => $this->plain($tender->getAttribute($field))];
                }
            }

            $tender->save();

            ActivityLogger::log($tender, $actor, 'tender.edited', 'تم تعديل العطاء: '.$reason, [
                'reason' => $reason,
                'changes' => $diff,
            ]);

            return $tender;
        });
    }

    public function extendDeadline(Tender $tender, User $actor, Carbon $deadline): Tender
    {
        $tender = $this->locked($tender, self::EDITABLE_WHILE_LIVE, 'لا يمكن تمديد موعد هذه المناقصة في حالتها الحالية.', function (Tender $tender) use ($actor, $deadline) {
            $old = $tender->offers_deadline;

            if ($old && $deadline->lessThanOrEqualTo($old)) {
                throw new InvalidTenderTransition('الموعد الجديد يجب أن يكون بعد الموعد الحالي.');
            }

            $tender->forceFill(['offers_deadline' => $deadline])->save();

            $days = $old ? (int) ceil($old->diffInMinutes($deadline) / 1440) : null;

            ActivityLogger::log(
                $tender,
                $actor,
                'deadline.extended',
                $days ? 'تم تمديد الموعد النهائي لمدة '.self::arabicDays($days) : 'تم تحديد الموعد النهائي',
                ['old' => $old?->toIso8601String(), 'new' => $deadline->toIso8601String()]
            );

            return $tender;
        });

        // Sent after the transaction commits, so a rolled-back change never notifies anyone.
        Notification::send($this->applicants($tender), new TenderDeadlineExtended($tender));

        return $tender;
    }

    public function pause(Tender $tender, User $actor): Tender
    {
        return $this->locked($tender, ['open'], 'يمكن إيقاف المناقصات المفتوحة فقط.', function (Tender $tender) use ($actor) {
            $tender->forceFill(['status' => 'paused'])->save();
            ActivityLogger::log($tender, $actor, 'tender.paused', 'تم إيقاف استقبال العروض مؤقتاً');

            return $tender;
        });
    }

    public function resume(Tender $tender, User $actor): Tender
    {
        return $this->locked($tender, ['paused'], 'يمكن استئناف المناقصات الموقوفة فقط.', function (Tender $tender) use ($actor) {
            if (! $tender->offers_deadline?->isFuture()) {
                throw new InvalidTenderTransition('انتهى الموعد النهائي لتقديم العروض. مدّد الموعد أولاً ثم استأنف.');
            }

            $tender->forceFill(['status' => 'open'])->save();
            ActivityLogger::log($tender, $actor, 'tender.resumed', 'تم استئناف استقبال العروض');

            return $tender;
        });
    }

    /** Also rejects every offer still in play, so providers are not left waiting. */
    public function cancel(Tender $tender, User $actor, string $reason): Tender
    {
        $tender = $this->locked($tender, ['draft', 'open', 'paused'], 'لا يمكن إلغاء هذه المناقصة في حالتها الحالية.', function (Tender $tender) use ($actor, $reason) {
            $tender->forceFill([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
                'cancelled_at' => now(),
            ])->save();

            $rejected = $tender->offers()
                ->whereIn('status', ['new', 'reviewed', 'shortlisted'])
                ->update([
                    'status' => 'rejected',
                    'rejection_reason' => 'تم إلغاء المناقصة',
                    'decided_at' => now(),
                    'updated_at' => now(),
                ]);

            ActivityLogger::log($tender, $actor, 'tender.cancelled', 'تم إلغاء العطاء: '.$reason, [
                'reason' => $reason,
                'rejected_offers' => $rejected,
            ]);

            return $tender;
        });

        Notification::send($this->applicants($tender), new TenderCancelled($tender));

        return $tender;
    }

    /**
     * Everyone who applied and has not withdrawn — the audience of tender-wide notices.
     *
     * @return Collection<int, User>
     */
    private function applicants(Tender $tender): Collection
    {
        return User::whereIn(
            'id',
            $tender->offers()->where('status', '!=', 'withdrawn')->select('provider_id')
        )->get();
    }

    /**
     * @param  list<string>  $allowed
     */
    private function locked(Tender $tender, array $allowed, string $conflictMessage, callable $change): Tender
    {
        return DB::transaction(function () use ($tender, $allowed, $conflictMessage, $change) {
            $locked = Tender::whereKey($tender->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, $allowed, true)) {
                throw new InvalidTenderTransition($conflictMessage);
            }

            return $change($locked);
        });
    }

    private function plain(mixed $value): mixed
    {
        return $value instanceof \DateTimeInterface ? Carbon::instance($value)->toIso8601String() : $value;
    }

    /** "يوم واحد" · "يومين" · "3 أيام" · "11 يوماً" */
    public static function arabicDays(int $days): string
    {
        return match (true) {
            $days === 1 => 'يوم واحد',
            $days === 2 => 'يومين',
            $days <= 10 => $days.' أيام',
            default => $days.' يوماً',
        };
    }
}
