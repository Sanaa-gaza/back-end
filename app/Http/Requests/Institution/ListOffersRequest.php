<?php

namespace App\Http\Requests\Institution;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** All offers across the institution's tenders (14.png). */
class ListOffersRequest extends FormRequest
{
    /** Tabs follow the tender's stage; the row badge is the offer's own status. */
    public const STAGES = [
        'awaiting' => ['open', 'paused'],
        'executing' => ['awarded'],
        'completed' => ['completed'],
    ];

    /** Withdrawn offers are hidden from the institution entirely. */
    public const OFFER_STATUSES = ['new', 'reviewed', 'shortlisted', 'accepted', 'rejected'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'stage' => ['nullable', Rule::in(array_keys(self::STAGES))],
            'status' => ['nullable', Rule::in(self::OFFER_STATUSES)],
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'stage.in' => 'مرحلة التصفية غير صحيحة.',
            'status.in' => 'حالة العرض غير صحيحة.',
            'search.max' => 'نص البحث يجب ألا يتجاوز 100 حرف.',
        ];
    }
}
