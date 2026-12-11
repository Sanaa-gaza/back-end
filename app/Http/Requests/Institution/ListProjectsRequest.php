<?php

namespace App\Http\Requests\Institution;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListProjectsRequest extends FormRequest
{
    /**
     * Tabs of 20.png => project statuses. "delivery" shows under "قيد التنفيذ"
     * with a "مراجعة الاستلام" badge.
     */
    public const TABS = [
        'executing' => ['executing', 'delivery'],
        'pending' => ['pending'],
        'completed' => ['completed'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in(array_keys(self::TABS))],
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'قيمة التبويب غير صالحة.',
            'search.max' => 'نص البحث يجب ألا يتجاوز 100 حرف.',
            'page.integer' => 'رقم الصفحة غير صالح.',
            'page.min' => 'رقم الصفحة غير صالح.',
        ];
    }
}
