<?php

namespace App\Http\Requests\Institution;

use Illuminate\Foundation\Http\FormRequest;

/** "طلب توضيح" on an offer — becomes a formal letter (correspondences). */
class StoreClarificationRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'subject.required' => 'موضوع طلب التوضيح مطلوب.',
            'subject.max' => 'الموضوع يجب ألا يتجاوز 150 حرفاً.',
            'body.required' => 'نص طلب التوضيح مطلوب.',
            'body.max' => 'النص يجب ألا يتجاوز 2000 حرف.',
        ];
    }
}
