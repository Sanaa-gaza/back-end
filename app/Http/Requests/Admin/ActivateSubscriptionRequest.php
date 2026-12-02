<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ActivateSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'months' => ['required', 'integer', 'min:1', 'max:12'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'months.required' => 'عدد أشهر الاشتراك مطلوب.',
            'months.integer' => 'عدد الأشهر يجب أن يكون رقماً صحيحاً.',
            'months.min' => 'أقل مدة اشتراك شهر واحد.',
            'months.max' => 'أقصى مدة اشتراك 12 شهراً.',
            'note.max' => 'الملاحظة يجب ألا تتجاوز 500 حرف.',
        ];
    }
}
