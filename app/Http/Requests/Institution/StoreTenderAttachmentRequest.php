<?php

namespace App\Http\Requests\Institution;

use App\Models\Attachment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Validator;

/**
 * Links a file already uploaded through POST /api/uploads. Only paths that exist
 * in the uploads folder and are not linked to anything else are accepted.
 */
class StoreTenderAttachmentRequest extends FormRequest
{
    public const MAX_ATTACHMENTS = 10;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'path' => ['required', 'string', 'max:255', 'regex:/^uploads\/[A-Za-z0-9._-]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'path.required' => 'مسار الملف مطلوب.',
            'path.regex' => 'مسار الملف غير صحيح.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $path = $this->input('path');

                if (! Storage::disk('public')->exists($path)) {
                    $validator->errors()->add('path', 'الملف غير موجود. ارفعه أولاً.');
                } elseif (Attachment::where('file_path', $path)->exists()) {
                    $validator->errors()->add('path', 'هذا الملف مرفق مسبقاً.');
                } elseif ($this->route('tender')->attachments()->count() >= self::MAX_ATTACHMENTS) {
                    $validator->errors()->add('path', 'لا يمكن إرفاق أكثر من '.self::MAX_ATTACHMENTS.' ملفات.');
                }
            },
        ];
    }
}
