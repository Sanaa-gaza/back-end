<?php

namespace App\Notifications;

use App\Models\Correspondence;

/**
 * "طلب توضيح" on an offer (S3-07). The letter itself is stored in
 * correspondences and will show in the provider's inbox (S3-16).
 */
class OfferClarificationRequested extends PlatformNotification
{
    public function __construct(public Correspondence $correspondence) {}

    protected function category(): string
    {
        return 'requests';
    }

    protected function type(): string
    {
        return 'offer.clarification_requested';
    }

    protected function title(): string
    {
        return 'طلب توضيح بخصوص عرضك';
    }

    protected function body(): string
    {
        return $this->correspondence->subject;
    }

    protected function actionUrl(): ?string
    {
        return '/dashboard/provider/correspondence/'.$this->correspondence->id;
    }
}
