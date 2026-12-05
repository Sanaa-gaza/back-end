<?php

namespace App\Http\Requests\Institution;

use App\Models\TenderClarification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** "إضافة توضيح للعطاء" (12.png). Immutable once stored. */
class StoreTenderClarificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category' => ['required', Rule::in(TenderClarification::CATEGORIES)],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:1000'],
            'confirm' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'category.required' => 'تصنيف التوضيح مطلوب.',
            'category.in' => 'تصنيف التوضيح غير صالح.',
            'title.required' => 'عنوان التوضيح مطلوب.',
            'title.max' => 'عنوان التوضيح يجب ألا يتجاوز 150 حرفاً.',
            'body.required' => 'نص التوضيح مطلوب.',
            'body.max' => 'نص التوضيح يجب ألا يتجاوز 1000 حرف.',
            'confirm.accepted' => 'يجب تأكيد نشر التوضيح لجميع المتقدمين.',
        ];
    }
}
