<?php

namespace App\Notifications;

use App\Models\Offer;

/** To the provider when the institution excludes their offer, with the reason (S3-07). */
class OfferRejected extends PlatformNotification
{
    public function __construct(public Offer $offer) {}

    protected function category(): string
    {
        return 'tenders';
    }

    protected function type(): string
    {
        return 'offer.rejected';
    }

    protected function title(): string
    {
        return 'تم استبعاد عرضك';
    }

    protected function body(): string
    {
        return sprintf(
            'استبعدت الجهة عرضك على المناقصة «%s». السبب: %s',
            $this->offer->tender->title,
            $this->offer->rejection_reason
        );
    }

    protected function actionUrl(): ?string
    {
        return '/dashboard/provider/offers/'.$this->offer->id;
    }
}
