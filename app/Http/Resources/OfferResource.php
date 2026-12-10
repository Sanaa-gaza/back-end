<?php

namespace App\Http\Resources;

use App\Models\Offer;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Full offer as the institution sees it (16, 18, 19.png). Build it with
 * OfferResource::full() so every endpoint returns the same shape. Includes
 * internal_note — only ever used under /api/institution/*.
 */
class OfferResource extends JsonResource
{
    public static function full(Offer $offer): self
    {
        $offer->load([
            'tender',
            'technicalItems',
            'priceItems',
            'attachments',
            'project',
            'provider' => fn ($q) => $q->with(ProviderSummaryResource::RELATIONS),
        ]);

        return new self($offer);
    }

    public function toArray(Request $request): array
    {
        $provider = $this->provider;
        $craftsman = $provider->role === 'craftsman' ? $provider->craftsman : null;

        return [
            'id' => $this->id,
            'reference_number' => $this->reference_number,
            'status' => $this->status,
            'submitted_at' => $this->submitted_at,
            'reviewed_at' => $this->reviewed_at,
            'decided_at' => $this->decided_at,
            'rejection_reason' => $this->rejection_reason,
            'tender' => [
                'id' => $this->tender->id,
                'title' => $this->tender->title,
                'reference_number' => $this->tender->reference_number,
                'status' => $this->tender->status,
            ],
            // "ملخص العرض" (16.png)
            'cover_message' => $this->cover_message,
            'total_price' => (float) $this->total_price,
            'execution_duration_days' => $this->execution_duration_days,
            'validity_days' => $this->validity_days,
            'start_within_days' => $this->start_within_days,
            'team_size' => $this->team_size,
            'warranty_months' => $this->warranty_months,
            'strengths' => $this->strengths ?? [],
            // "العرض الفني" (18.png)
            'technical_items' => $this->technicalItems->map(fn ($item, $i) => [
                'number' => $i + 1,
                'title' => $item->title,
                'description' => $item->description,
            ])->values(),
            // "العرض المالي" (19.png) — total always equals the sum of items.
            'price_items' => $this->priceItems->map(fn ($item) => [
                'description' => $item->description,
                'amount' => (float) $item->amount,
            ])->values(),
            'attachments' => AttachmentResource::collection($this->attachments),
            'attachments_count' => $this->attachments->count(),
            // "بيانات مقدم الخدمة"
            'provider' => [
                ...(new ProviderSummaryResource($provider))->toArray($request),
                'reviews_count' => $craftsman ? (int) $craftsman->reviews_count : null,
                'completed_projects_count' => Project::where('provider_id', $provider->id)->where('status', 'completed')->count(),
            ],
            'internal_note' => $this->internal_note,
            'project_id' => $this->project?->id,
            'can_decide' => in_array($this->status, ['new', 'reviewed', 'shortlisted'], true)
                && in_array($this->tender->status, ['open', 'paused'], true),
        ];
    }
}
