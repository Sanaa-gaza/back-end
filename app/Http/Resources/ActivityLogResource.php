<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** One line of "سجل النشاط" (10.png). Expects actor loaded. */
class ActivityLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event' => $this->event,
            'description' => $this->description,
            'actor' => $this->actor
                ? ['id' => $this->actor->id, 'name' => $this->actor->full_name]
                : null,
            'created_at' => $this->created_at,
        ];
    }
}
