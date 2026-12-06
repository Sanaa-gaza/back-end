<?php

namespace App\Http\Resources;

use App\Models\Tender;
use App\Support\TenderRules;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Full tender as the institution sees it. Build it with TenderResource::full()
 * so every endpoint returns the same shape.
 */
class TenderResource extends JsonResource
{
    public const RELATIONS = ['category', 'governorate', 'area', 'services', 'attachments', 'project'];

    public static function full(Tender $tender): self
    {
        return new self($tender->load(self::RELATIONS)->loadCount('offers'));
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference_number' => $this->reference_number,
            'draft_number' => $this->status === 'draft'
                ? sprintf('DRF-%s-%04d', $this->created_at->format('Y'), $this->id)
                : null,
            'status' => $this->status,
            'title' => $this->title,
            'category' => $this->whenLoaded('category', fn () => $this->category
                ? new TenderCategoryResource($this->category)
                : null),
            'governorate' => $this->whenLoaded('governorate', fn () => $this->governorate
                ? ['id' => $this->governorate->id, 'name' => $this->governorate->name]
                : null),
            'area' => $this->whenLoaded('area', fn () => $this->area
                ? ['id' => $this->area->id, 'name' => $this->area->name]
                : null),
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'description' => $this->description,
            'scope_of_work' => $this->scope_of_work,
            'scope_items' => self::lines($this->scope_of_work),
            'qualification_requirements' => $this->qualification_requirements,
            'requirement_items' => self::lines($this->qualification_requirements),
            'services' => $this->whenLoaded('services', fn () => $this->services
                ->map(fn ($service) => ['id' => $service->id, 'name' => $service->name])
                ->values()),
            'estimated_budget' => $this->estimated_budget !== null ? (float) $this->estimated_budget : null,
            'execution_duration_days' => $this->execution_duration_days,
            'expected_start_date' => $this->expected_start_date?->toDateString(),
            'offers_deadline' => $this->offers_deadline,
            'is_accepting_offers' => $this->resource->isAcceptingOffers(),
            'contact' => [
                'name' => $this->contact_name,
                'title' => $this->contact_title,
                'email' => $this->contact_email,
            ],
            'attachments' => AttachmentResource::collection($this->whenLoaded('attachments')),
            'completion_percent' => $this->resource->completionPercent(),
            'offers_count' => $this->whenCounted('offers', fn ($count) => (int) $count),
            // Recipients of "رسالة للمتقدمين" (11.png): offers not withdrawn.
            'applicants_count' => TenderRules::applicantsCount($this->resource),
            // "حالة النشر" card (8.png). Inquiries arrive with the provider dashboard.
            'stats' => [
                'views_count' => $this->views_count ?? 0,
                'saves_count' => $this->saves_count ?? 0,
                'inquiries_count' => 0,
            ],
            'project_id' => $this->whenLoaded('project', fn () => $this->project?->id),
            'published_at' => $this->published_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /** One item per line, leading bullets stripped — ready to render as a list. */
    private static function lines(?string $text): array
    {
        if ($text === null) {
            return [];
        }

        return collect(preg_split('/\R/u', $text))
            ->map(fn ($line) => trim(preg_replace('/^\s*[•\-\*·]\s*/u', '', $line)))
            ->filter()
            ->values()
            ->all();
    }
}
