<?php

namespace App\Http\Requests\Institution;

use Illuminate\Foundation\Http\FormRequest;

class UpdateChecklistItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'checked' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'checked.required' => 'يجب تحديد حالة البند.',
            'checked.boolean' => 'حالة البند غير صالحة.',
        ];
    }
}
