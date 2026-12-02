<?php

namespace App\Http\Requests\Institution;

use App\Support\TenderRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Later wizard saves on a draft. Every field optional; only sent fields change. */
class UpdateTenderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return TenderRules::draft();
    }

    public function messages(): array
    {
        return TenderRules::messages();
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                // Compare against what will be stored: the sent value, or the current one.
                $tender = $this->route('tender');
                $governorateId = $this->has('governorate_id') ? $this->input('governorate_id') : $tender->governorate_id;
                $areaId = $this->has('area_id') ? $this->input('area_id') : $tender->area_id;

                if (! TenderRules::areaBelongsToGovernorate($governorateId, $areaId)) {
                    $validator->errors()->add('area_id', TenderRules::AREA_MISMATCH_MESSAGE);
                }
            },
        ];
    }
}
