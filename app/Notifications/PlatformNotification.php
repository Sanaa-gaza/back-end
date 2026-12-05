<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Base for every in-platform notification (Sprint 3 spec, S3-15). Each one is
 * stored with the same data shape so the bell renders them all alike:
 * { category, type, title, body, action_url }.
 *
 * Email is not sent from here yet: it runs after the response (no queue worker
 * on Railway). User preferences (S3-18) will be checked in via() once they exist.
 */
abstract class PlatformNotification extends Notification
{
    public const CATEGORIES = ['requests', 'tenders', 'financial'];

    /** One of self::CATEGORIES — the filter tabs in 2.png. */
    abstract protected function category(): string;

    /** Machine name the frontend uses to pick the icon, e.g. "tender.cancelled". */
    abstract protected function type(): string;

    abstract protected function title(): string;

    abstract protected function body(): string;

    /** Frontend route to open when the notification is clicked. */
    abstract protected function actionUrl(): ?string;

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** Laravel stores this in notifications.type; keep the class name out of the API. */
    public function databaseType(object $notifiable): string
    {
        return $this->type();
    }

    public function toArray(object $notifiable): array
    {
        return [
            'category' => $this->category(),
            'type' => $this->type(),
            'title' => $this->title(),
            'body' => $this->body(),
            'action_url' => $this->actionUrl(),
        ];
    }
}
