<?php

namespace App\Http\Requests\Institution;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Applicants of one tender (15.png). */
class ListTenderOffersRequest extends FormRequest
{
    /** sort key => [column, direction] */
    public const SORTS = [
        'newest' => ['submitted_at', 'desc'],
        'price_asc' => ['total_price', 'asc'],
        'price_desc' => ['total_price', 'desc'],
        'duration_asc' => ['execution_duration_days', 'asc'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in(ListOffersRequest::OFFER_STATUSES)],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'حالة العرض غير صحيحة.',
            'sort.in' => 'طريقة الترتيب غير صحيحة.',
        ];
    }
}
