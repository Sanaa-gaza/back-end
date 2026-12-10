<?php

namespace App\Actions\Offers;

use App\Exceptions\InvalidTenderTransition;
use App\Models\Correspondence;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Tender;
use App\Models\User;
use App\Notifications\OfferAccepted;
use App\Notifications\OfferClarificationRequested;
use App\Notifications\OfferNotSelected;
use App\Notifications\OfferRejected;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * What an institution decides about an offer (Sprint 3 spec, S3-07). Each
 * action locks the tender and the offer, re-checks both statuses under the
 * lock (wrong status → 409), and notifies only after the transaction commits.
 */
class OfferDecisions
{
    /** Offers the institution can still act on. */
    public const OPEN_OFFER_STATUSES = ['new', 'reviewed', 'shortlisted'];

    /** Tenders whose offers can still be decided. */
    public const DECIDABLE_TENDER_STATUSES = ['open', 'paused'];

    /** First opening of a new offer marks it reviewed. Safe to call on every view. */
    public function markReviewed(Offer $offer): Offer
    {
        if ($offer->status === 'new') {
            Offer::whereKey($offer->id)->where('status', 'new')
                ->update(['status' => 'reviewed', 'reviewed_at' => now(), 'updated_at' => now()]);
            $offer->refresh();
        }

        return $offer;
    }

    public function shortlist(Offer $offer, User $actor): Offer
    {
        return $this->locked($offer, ['new', 'reviewed'], 'هذا العرض في القائمة المختصرة أو لم يعد قابلاً للتعديل.', function (Offer $offer, Tender $tender) use ($actor) {
            $offer->forceFill([
                'status' => 'shortlisted',
                'reviewed_at' => $offer->reviewed_at ?? now(),
            ])->save();

            ActivityLogger::log($tender, $actor, 'offer.shortlisted', 'أُضيف عرض '.$offer->provider->full_name.' إلى القائمة المختصرة', [
                'offer_id' => $offer->id,
            ]);

            return $offer;
        });
    }

    public function unshortlist(Offer $offer, User $actor): Offer
    {
        return $this->locked($offer, ['shortlisted'], 'هذا العرض ليس في القائمة المختصرة.', function (Offer $offer, Tender $tender) use ($actor) {
            $offer->forceFill(['status' => 'reviewed'])->save();

            ActivityLogger::log($tender, $actor, 'offer.unshortlisted', 'أُزيل عرض '.$offer->provider->full_name.' من القائمة المختصرة', [
                'offer_id' => $offer->id,
            ]);

            return $offer;
        });
    }

    public function reject(Offer $offer, User $actor, string $reason): Offer
    {
        $offer = $this->locked($offer, self::OPEN_OFFER_STATUSES, 'لا يمكن استبعاد هذا العرض في حالته الحالية.', function (Offer $offer, Tender $tender) use ($actor, $reason) {
            $offer->forceFill([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'reviewed_at' => $offer->reviewed_at ?? now(),
                'decided_at' => now(),
            ])->save();

            ActivityLogger::log($tender, $actor, 'offer.rejected', 'تم استبعاد عرض '.$offer->provider->full_name, [
                'offer_id' => $offer->id,
                'reason' => $reason,
            ]);

            return $offer;
        });

        $offer->provider->notify(new OfferRejected($offer));

        return $offer;
    }

    /**
     * Awards the tender: accepts this offer, rejects the others still in play
     * and creates the project — all or nothing. Final; there is no undo.
     */
    public function accept(Offer $offer, User $actor): Offer
    {
        $losers = collect();

        $offer = $this->locked($offer, self::OPEN_OFFER_STATUSES, 'لا يمكن قبول هذا العرض في حالته الحالية.', function (Offer $offer, Tender $tender) use ($actor, &$losers) {
            $now = now();

            $offer->forceFill([
                'status' => 'accepted',
                'reviewed_at' => $offer->reviewed_at ?? $now,
                'decided_at' => $now,
            ])->save();

            $others = $tender->offers()
                ->whereKeyNot($offer->id)
                ->whereIn('status', self::OPEN_OFFER_STATUSES);
            $losers = User::whereIn('id', (clone $others)->select('provider_id'))->get();
            $others->update([
                'status' => 'rejected',
                'rejection_reason' => 'تمت ترسية المناقصة على عرض آخر',
                'decided_at' => $now,
                'updated_at' => $now,
            ]);

            $tender->forceFill(['status' => 'awarded'])->save();

            $project = Project::create([
                'tender_id' => $tender->id,
                'offer_id' => $offer->id,
                'institution_id' => $tender->institution_id,
                'provider_id' => $offer->provider_id,
                'title' => Str::limit($tender->title, 100, ''),
                'contract_value' => $offer->total_price,
                'duration_days' => $offer->execution_duration_days,
                'status' => 'pending',
            ]);
            $project->assignReferenceNumber();

            ActivityLogger::log($tender, $actor, 'offer.accepted', 'تمت ترسية المناقصة على '.$offer->provider->full_name, [
                'offer_id' => $offer->id,
                'project_id' => $project->id,
                'rejected_offers' => $losers->count(),
            ]);
            ActivityLogger::log($project, $actor, 'project.created', 'تم إنشاء المشروع بعد قبول العرض '.$offer->reference_number, [
                'offer_id' => $offer->id,
            ]);

            return $offer;
        });

        $offer->load(['project', 'tender']);
        $offer->provider->notify(new OfferAccepted($offer->project));
        Notification::send($losers, new OfferNotSelected($offer->tender));

        return $offer;
    }

    /**
     * "طلب توضيح": a formal outgoing letter tied to the offer (shows in the
     * correspondence screens, S3-16) plus an in-platform notification.
     */
    public function requestClarification(Offer $offer, User $actor, string $subject, string $body): Correspondence
    {
        $letter = null;

        $this->locked($offer, self::OPEN_OFFER_STATUSES, 'لا يمكن طلب توضيح على هذا العرض في حالته الحالية.', function (Offer $offer, Tender $tender) use ($actor, $subject, $body, &$letter) {
            $letter = Correspondence::create([
                'offer_id' => $offer->id,
                'sender_id' => $actor->id,
                'recipient_id' => $offer->provider_id,
                'type' => 'clarification_request',
                'subject' => $subject,
                'body' => $body,
                'status' => 'new',
            ]);
            $letter->assignReferenceNumber();

            ActivityLogger::log($tender, $actor, 'offer.clarification_requested', 'تم طلب توضيح من '.$offer->provider->full_name.': '.$subject, [
                'offer_id' => $offer->id,
                'correspondence_id' => $letter->id,
            ]);

            return $offer;
        });

        $letter->recipient->notify(new OfferClarificationRequested($letter));

        return $letter;
    }

    /**
     * @param  list<string>  $allowedOfferStatuses
     * @param  callable(Offer, Tender): Offer  $change
     */
    private function locked(Offer $offer, array $allowedOfferStatuses, string $conflictMessage, callable $change): Offer
    {
        return DB::transaction(function () use ($offer, $allowedOfferStatuses, $conflictMessage, $change) {
            // Tender first, then offer: the same order everywhere, so two decisions cannot deadlock.
            $tender = Tender::whereKey($offer->tender_id)->lockForUpdate()->firstOrFail();
            $locked = Offer::whereKey($offer->id)->lockForUpdate()->firstOrFail();

            if (! in_array($tender->status, self::DECIDABLE_TENDER_STATUSES, true)) {
                throw new InvalidTenderTransition('لا يمكن اتخاذ قرار على العروض بعد ترسية المناقصة أو إغلاقها.');
            }

            if (! in_array($locked->status, $allowedOfferStatuses, true)) {
                throw new InvalidTenderTransition($conflictMessage);
            }

            return $change($locked, $tender);
        });
    }
}
