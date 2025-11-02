<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'company_id' => ['required','exists:companies,id'],
            'user_company_id' => ['nullable','exists:companies,id'],
            'type' => ['required','string'],
        ];
    }
}
