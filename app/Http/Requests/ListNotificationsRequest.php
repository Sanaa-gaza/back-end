<?php

namespace App\Http\Requests;

use App\Notifications\PlatformNotification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListNotificationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category' => ['nullable', Rule::in(PlatformNotification::CATEGORIES)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'category.in' => 'تصنيف الإشعارات غير صالح.',
        ];
    }
}
