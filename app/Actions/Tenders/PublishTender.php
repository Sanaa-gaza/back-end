<?php

namespace App\Actions\Tenders;

use App\Models\Tender;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\TenderRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;

class PublishTender
{
    /** What is still missing or invalid on the stored tender. Empty bag = ready. */
    public function errors(Tender $tender): MessageBag
    {
        $data = [
            ...$tender->only([
                'title', 'category_id', 'governorate_id', 'area_id', 'latitude', 'longitude',
                'description', 'scope_of_work', 'qualification_requirements', 'estimated_budget',
                'execution_duration_days', 'contact_name', 'contact_title', 'contact_email',
            ]),
            'expected_start_date' => $tender->expected_start_date?->toDateString(),
            'offers_deadline' => $tender->offers_deadline?->toDateTimeString(),
            'service_ids' => $tender->services()->pluck('services.id')->all(),
        ];

        $validator = Validator::make($data, TenderRules::publish(), TenderRules::messages());

        $validator->after(function ($validator) use ($tender) {
            if (! TenderRules::areaBelongsToGovernorate($tender->governorate_id, $tender->area_id)) {
                $validator->errors()->add('area_id', TenderRules::AREA_MISMATCH_MESSAGE);
            }
        });

        $validator->passes();

        return $validator->errors();
    }

    /**
     * Publishes a draft. Returns null if it is no longer a draft (e.g. two
     * publish requests raced), so the caller can answer 409.
     */
    public function handle(Tender $tender, User $actor): ?Tender
    {
        return DB::transaction(function () use ($tender, $actor) {
            $tender = Tender::whereKey($tender->id)->lockForUpdate()->first();

            if ($tender->status !== 'draft') {
                return null;
            }

            $tender->forceFill([
                'status' => 'open',
                'published_at' => now(),
                'reference_number' => $tender->makeReferenceNumber(),
            ])->save();

            ActivityLogger::log($tender, $actor, 'tender.published', 'تم نشر العطاء بنجاح');

            return $tender;
        });
    }
}
