<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One applicant card on a tender (15.png). Expects provider loaded with
 * ProviderSummaryResource::RELATIONS.
 */
class ApplicantCardResource extends JsonResource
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
            'provider' => new ProviderSummaryResource($this->provider),
        ];
    }
}
