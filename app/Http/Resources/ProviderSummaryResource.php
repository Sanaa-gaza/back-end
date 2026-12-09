<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A provider (craftsman or contractor user) as an institution sees them next
 * to an offer. Wraps a User; expects craftsman.craft, contractor, governorate
 * and area loaded. Never exposes ID documents or contact details.
 */
class ProviderSummaryResource extends JsonResource
{
    public const RELATIONS = ['craftsman.craft', 'contractor', 'governorate', 'area'];

    public function toArray(Request $request): array
    {
        $craftsman = $this->role === 'craftsman' ? $this->craftsman : null;
        $contractor = $this->role === 'contractor' ? $this->contractor : null;
        $profile = $craftsman ?? $contractor;
        $location = collect([$this->governorate?->name, $this->area?->name])->filter()->implode('، ');

        return [
            'id' => $this->id,
            'name' => $this->full_name,
            'type' => $this->role,
            'specialization' => $craftsman?->craft?->name ?? $contractor?->main_specialization,
            'years_experience' => $profile?->years_experience,
            'location' => $location !== '' ? $location : null,
            'bio' => $craftsman?->bio ?? $contractor?->description,
            'photo_path' => $craftsman?->personal_photo_path,
            'is_verified' => $profile?->status === 'approved',
            'avg_rating' => $craftsman ? (float) $craftsman->avg_rating : null,
        ];
    }
}
