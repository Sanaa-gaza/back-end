<?php

namespace App\Http\Requests\Institution;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** "رسالة للمتقدمين" (11.png). */
class StoreTenderBroadcastRequest extends FormRequest
{
    public const CHANNELS = ['in_app', 'email'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:1000'],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => ['required', 'string', 'distinct', Rule::in(self::CHANNELS)],
        ];
    }

    public function messages(): array
    {
        return [
            'subject.required' => 'موضوع الرسالة مطلوب.',
            'subject.max' => 'موضوع الرسالة يجب ألا يتجاوز 150 حرفاً.',
            'body.required' => 'نص الرسالة مطلوب.',
            'body.max' => 'نص الرسالة يجب ألا يتجاوز 1000 حرف.',
            'channels.required' => 'اختر طريقة إرسال واحدة على الأقل.',
            'channels.array' => 'طريقة الإرسال غير صالحة.',
            'channels.min' => 'اختر طريقة إرسال واحدة على الأقل.',
            'channels.*.in' => 'طريقة الإرسال غير صالحة.',
            'channels.*.distinct' => 'لا يمكن تكرار طريقة الإرسال.',
        ];
    }
}
