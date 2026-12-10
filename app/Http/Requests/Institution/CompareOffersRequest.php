<?php

namespace App\Http\Requests\Institution;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** "مقارنة العروض" (17.png): 2–3 offers from the same tender, none withdrawn. */
class CompareOffersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:2', 'max:3'],
            'ids.*' => ['required', 'integer', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'ids.required' => 'اختر عرضين إلى ثلاثة عروض للمقارنة.',
            'ids.array' => 'اختر عرضين إلى ثلاثة عروض للمقارنة.',
            'ids.min' => 'اختر عرضين على الأقل للمقارنة.',
            'ids.max' => 'يمكن مقارنة ثلاثة عروض كحد أقصى.',
            'ids.*.integer' => 'رقم العرض غير صحيح.',
            'ids.*.distinct' => 'لا يمكن تكرار نفس العرض في المقارنة.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $tender = $this->route('tender');
            $ids = array_map('intval', $this->input('ids'));
            $found = $tender->offers()->whereIn('id', $ids)->where('status', '!=', 'withdrawn')->count();

            if ($found !== count($ids)) {
                $validator->errors()->add('ids', 'كل العروض المختارة يجب أن تكون من هذه المناقصة.');
            }
        }];
    }
}
