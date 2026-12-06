<?php

namespace App\Notifications;

use App\Models\TenderBroadcast;

/** "رسالة للمتقدمين" delivered in the platform (S3-05, 11.png). */
class TenderBroadcastReceived extends PlatformNotification
{
    public function __construct(public TenderBroadcast $broadcast) {}

    protected function category(): string
    {
        return 'tenders';
    }

    protected function type(): string
    {
        return 'tender.broadcast';
    }

    protected function title(): string
    {
        return 'رسالة من الجهة: '.$this->broadcast->subject;
    }

    protected function body(): string
    {
        return $this->broadcast->body;
    }

    protected function actionUrl(): ?string
    {
        return '/dashboard/provider/tenders/'.$this->broadcast->tender_id;
    }
}
