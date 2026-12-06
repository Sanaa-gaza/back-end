<?php

namespace App\Http\Requests\Institution;

use App\Support\TenderRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** First wizard save: creates a draft. Only the title is required. */
class StoreTenderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = TenderRules::draft();
        $rules['title'] = array_values(array_diff($rules['title'], ['sometimes']));

        return $rules;
    }

    public function messages(): array
    {
        return TenderRules::messages();
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! TenderRules::areaBelongsToGovernorate($this->input('governorate_id'), $this->input('area_id'))) {
                    $validator->errors()->add('area_id', TenderRules::AREA_MISMATCH_MESSAGE);
                }
            },
        ];
    }
}
