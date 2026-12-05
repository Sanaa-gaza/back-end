<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Expects author loaded. */
class TenderClarificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'title' => $this->title,
            'body' => $this->body,
            'author' => $this->whenLoaded('author', fn () => $this->author
                ? ['id' => $this->author->id, 'name' => $this->author->full_name]
                : null),
            'created_at' => $this->created_at,
        ];
    }
}
