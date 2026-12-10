<?php

namespace App\Notifications;

use App\Models\Project;

/** To the winning provider (S3-07). */
class OfferAccepted extends PlatformNotification
{
    public function __construct(public Project $project) {}

    protected function category(): string
    {
        return 'tenders';
    }

    protected function type(): string
    {
        return 'offer.accepted';
    }

    protected function title(): string
    {
        return 'تم قبول عرضك';
    }

    protected function body(): string
    {
        return sprintf(
            'تمت ترسية المناقصة «%s» عليك. تم إنشاء المشروع %s — بانتظار بدء التنفيذ.',
            $this->project->title,
            $this->project->reference_number
        );
    }

    protected function actionUrl(): ?string
    {
        // Provider dashboard routes are settled in the craftsman/contractor sprint.
        return '/dashboard/provider/projects/'.$this->project->id;
    }
}
