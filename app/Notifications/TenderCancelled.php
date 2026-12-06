<?php

namespace App\Notifications;

use App\Models\Tender;

/** To every provider who applied (offer not withdrawn) when the tender is cancelled (S3-04). */
class TenderCancelled extends PlatformNotification
{
    public function __construct(public Tender $tender) {}

    protected function category(): string
    {
        return 'tenders';
    }

    protected function type(): string
    {
        return 'tender.cancelled';
    }

    protected function title(): string
    {
        return 'تم إلغاء المناقصة';
    }

    protected function body(): string
    {
        return sprintf(
            'ألغت الجهة المناقصة «%s» (%s). السبب: %s',
            $this->tender->title,
            $this->tender->reference_number,
            $this->tender->cancellation_reason
        );
    }

    protected function actionUrl(): ?string
    {
        return '/dashboard/provider/tenders/'.$this->tender->id;
    }
}
