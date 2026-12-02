<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Writes one line to a tender's or project's timeline ("سجل النشاط"). */
class ActivityLogger
{
    public static function log(Model $subject, ?User $actor, string $event, string $description, array $properties = []): ActivityLog
    {
        return ActivityLog::create([
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'actor_id' => $actor?->id,
            'event' => $event,
            'description' => $description,
            'properties' => $properties ?: null,
        ]);
    }
}
