<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of "العروض" (14.png). Expects tender (with applicants_count) and
 * provider loaded.
 */
class OfferListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference_number' => $this->reference_number,
            'status' => $this->status,
            'total_price' => (float) $this->total_price,
            'execution_duration_days' => $this->execution_duration_days,
            'submitted_at' => $this->submitted_at,
            'tender' => [
                'id' => $this->tender->id,
                'title' => $this->tender->title,
                'reference_number' => $this->tender->reference_number,
                'status' => $this->tender->status,
                'applicants_count' => (int) $this->tender->applicants_count,
            ],
            'provider' => [
                'id' => $this->provider->id,
                'name' => $this->provider->full_name,
                'type' => $this->provider->role,
            ],
        ];
    }
}
