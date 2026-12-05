<?php

namespace App\Notifications;

use Illuminate\Support\Carbon;

/** To the institution when an admin records a payment (S3-22). */
class SubscriptionActivated extends PlatformNotification
{
    public function __construct(public Carbon $endsAt) {}

    protected function category(): string
    {
        return 'financial';
    }

    protected function type(): string
    {
        return 'subscription.activated';
    }

    protected function title(): string
    {
        return 'تم تفعيل اشتراكك';
    }

    protected function body(): string
    {
        return 'تم تفعيل اشتراكك حتى '.$this->endsAt->format('Y-m-d').'. يمكنك الآن نشر المناقصات.';
    }

    protected function actionUrl(): ?string
    {
        return '/dashboard/institution/subscription';
    }
}
