<?php

namespace App\Http\Requests\Institution;

use App\Support\TenderRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * One endpoint, two modes, chosen by the tender's status:
 * - draft:        wizard saves — every field optional, only sent fields change (S3-01).
 * - open/paused:  "تعديل العطاء" — a few fields plus a mandatory reason (S3-04).
 * Any other status falls back to the draft rules; the controller then answers 409.
 */
class UpdateTenderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function isLiveEdit(): bool
    {
        return in_array($this->route('tender')->status, ['open', 'paused'], true);
    }

    public function rules(): array
    {
        return $this->isLiveEdit() ? TenderRules::live() : TenderRules::draft();
    }

    public function messages(): array
    {
        return $this->isLiveEdit() ? TenderRules::liveMessages() : TenderRules::messages();
    }

    public function after(): array
    {
        return [fn (Validator $validator) => $this->isLiveEdit()
            ? $this->checkLiveEdit($validator)
            : $this->checkDraft($validator)];
    }

    private function checkDraft(Validator $validator): void
    {
        // Compare against what will be stored: the sent value, or the current one.
        $tender = $this->route('tender');
        $governorateId = $this->has('governorate_id') ? $this->input('governorate_id') : $tender->governorate_id;
        $areaId = $this->has('area_id') ? $this->input('area_id') : $tender->area_id;

        if (! TenderRules::areaBelongsToGovernorate($governorateId, $areaId)) {
            $validator->errors()->add('area_id', TenderRules::AREA_MISMATCH_MESSAGE);
        }
    }

    private function checkLiveEdit(Validator $validator): void
    {
        $tender = $this->route('tender');
        $editable = [...TenderRules::LIVE_EDITABLE, ...TenderRules::LIVE_EDITABLE_BEFORE_OFFERS];

        if (! $this->hasAny($editable)) {
            $validator->errors()->add('reason', 'لم يتم إرسال أي تعديل.');

            return;
        }

        if (! $tender->offers()->exists()) {
            return;
        }

        foreach (TenderRules::LIVE_EDITABLE_BEFORE_OFFERS as $field) {
            if ($this->has($field)) {
                $validator->errors()->add($field, 'لا يمكن تعديل نطاق الأعمال أو المتطلبات أو التصنيف بعد استلام أول عرض. استخدم «إضافة توضيح» بدلاً من ذلك.');
            }
        }

        // Providers already preparing offers must not lose time they were promised.
        if ($this->filled('offers_deadline') && ! $validator->errors()->has('offers_deadline')
            && $tender->offers_deadline && $this->date('offers_deadline')->lessThan($tender->offers_deadline)) {
            $validator->errors()->add('offers_deadline', 'لا يمكن تقديم الموعد النهائي بعد استلام عروض. يمكنك تمديده فقط.');
        }
    }
}
