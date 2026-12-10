<?php

namespace App\Http\Requests\Institution;

use Illuminate\Foundation\Http\FormRequest;

/** "ملاحظة داخلية" (16.png). Never visible to the provider. Empty clears it. */
class UpdateOfferNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'internal_note' => ['present', 'nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'internal_note.present' => 'حقل الملاحظة مطلوب (أرسله فارغاً لحذف الملاحظة).',
            'internal_note.max' => 'الملاحظة يجب ألا تتجاوز 1000 حرف.',
        ];
    }
}
