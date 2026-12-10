<?php

namespace App\Http\Requests\Institution;

use Illuminate\Foundation\Http\FormRequest;

/** "استبعاد العرض". The reason reaches the provider. */
class RejectOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'سبب الاستبعاد مطلوب.',
            'reason.max' => 'سبب الاستبعاد يجب ألا يتجاوز 500 حرف.',
        ];
    }
}
