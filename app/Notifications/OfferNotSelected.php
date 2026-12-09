<?php

namespace App\Notifications;

use App\Models\Tender;

/** To every other provider whose offer was still in play when the tender was awarded (S3-07). */
class OfferNotSelected extends PlatformNotification
{
    public function __construct(public Tender $tender) {}

    protected function category(): string
    {
        return 'tenders';
    }

    protected function type(): string
    {
        return 'offer.not_selected';
    }

    protected function title(): string
    {
        return 'لم يتم اختيار عرضك';
    }

    protected function body(): string
    {
        return sprintf(
            'تمت ترسية المناقصة «%s» (%s) على عرض آخر. شكراً لمشاركتك.',
            $this->tender->title,
            $this->tender->reference_number
        );
    }

    protected function actionUrl(): ?string
    {
        return '/dashboard/provider/tenders/'.$this->tender->id;
    }
}
