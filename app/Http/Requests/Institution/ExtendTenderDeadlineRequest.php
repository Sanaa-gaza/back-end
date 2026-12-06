<?php

namespace App\Http\Requests\Institution;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ExtendTenderDeadlineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'offers_deadline' => ['required', 'date', 'after:'.now()->addHour()->toDateTimeString()],
        ];
    }

    public function messages(): array
    {
        return [
            'offers_deadline.required' => 'الموعد النهائي الجديد مطلوب.',
            'offers_deadline.date' => 'الموعد النهائي غير صحيح.',
            'offers_deadline.after' => 'الموعد النهائي يجب أن يكون بعد ساعة على الأقل من الآن.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $current = $this->route('tender')->offers_deadline;

                if ($validator->errors()->isEmpty() && $current && ! $this->date('offers_deadline')->greaterThan($current)) {
                    $validator->errors()->add('offers_deadline', 'الموعد الجديد يجب أن يكون بعد الموعد الحالي.');
                }
            },
        ];
    }
}
