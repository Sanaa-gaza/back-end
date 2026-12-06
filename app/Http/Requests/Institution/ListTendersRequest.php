<?php

namespace App\Http\Requests\Institution;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListTendersRequest extends FormRequest
{
    /** List tabs (7.png). "open" covers open and paused tenders. */
    public const TABS = ['open', 'awarded', 'completed', 'cancelled', 'draft'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in(self::TABS)],
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'حالة التصفية غير صحيحة.',
            'search.max' => 'نص البحث يجب ألا يتجاوز 100 حرف.',
        ];
    }
}
