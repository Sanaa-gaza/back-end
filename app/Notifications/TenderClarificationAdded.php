<?php

namespace App\Notifications;

use App\Models\Tender;
use App\Models\TenderClarification;

/** A clarification was published on a tender the provider applied to (S3-05, 12.png). */
class TenderClarificationAdded extends PlatformNotification
{
    public function __construct(public Tender $tender, public TenderClarification $clarification) {}

    protected function category(): string
    {
        return 'tenders';
    }

    protected function type(): string
    {
        return 'tender.clarification_added';
    }

    protected function title(): string
    {
        return 'توضيح جديد على المناقصة';
    }

    protected function body(): string
    {
        return sprintf(
            'أضافت الجهة توضيحاً على المناقصة «%s» (%s): %s',
            $this->tender->title,
            $this->tender->reference_number,
            $this->clarification->title
        );
    }

    protected function actionUrl(): ?string
    {
        return '/dashboard/provider/tenders/'.$this->tender->id;
    }
}
