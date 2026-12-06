<?php

namespace App\Notifications;

use App\Models\Tender;

/** To providers with a live offer when the institution extends the deadline (S3-04). */
class TenderDeadlineExtended extends PlatformNotification
{
    public function __construct(public Tender $tender) {}

    protected function category(): string
    {
        return 'tenders';
    }

    protected function type(): string
    {
        return 'tender.deadline_extended';
    }

    protected function title(): string
    {
        return 'تم تمديد موعد تقديم العروض';
    }

    protected function body(): string
    {
        return sprintf(
            'تم تمديد الموعد النهائي للمناقصة «%s» (%s) حتى %s.',
            $this->tender->title,
            $this->tender->reference_number,
            $this->tender->offers_deadline->format('Y-m-d H:i')
        );
    }

    protected function actionUrl(): ?string
    {
        // Provider dashboard routes are settled in the craftsman sprint.
        return '/dashboard/provider/tenders/'.$this->tender->id;
    }
}
