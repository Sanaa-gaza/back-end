<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of the tenders list (7.png). Expects category, governorate and area
 * loaded and offers_count counted.
 */
class TenderListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $location = collect([$this->governorate?->name, $this->area?->name])->filter()->implode(' - ');

        return [
            'id' => $this->id,
            'reference_number' => $this->reference_number,
            'draft_number' => $this->status === 'draft'
                ? sprintf('DRF-%s-%04d', $this->created_at->format('Y'), $this->id)
                : null,
            'title' => $this->title,
            'status' => $this->status,
            'category' => $this->category ? new TenderCategoryResource($this->category) : null,
            'location' => $location !== '' ? $location : null,
            'offers_deadline' => $this->offers_deadline,
            'is_accepting_offers' => $this->resource->isAcceptingOffers(),
            'offers_count' => (int) $this->offers_count,
            'completion_percent' => $this->status === 'draft' ? $this->resource->completionPercent() : null,
            'published_at' => $this->published_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
