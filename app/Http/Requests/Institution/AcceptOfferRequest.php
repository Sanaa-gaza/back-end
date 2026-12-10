<?php

namespace App\Http\Requests\Institution;

use Illuminate\Foundation\Http\FormRequest;

/** Accepting is final, so the frontend must confirm first and send confirm=true. */
class AcceptOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'confirm' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'confirm.accepted' => 'يجب تأكيد قبول العرض. القبول نهائي ولا يمكن التراجع عنه.',
        ];
    }
}
