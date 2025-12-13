<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AcceptEstimateWithDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Public request
    }

    public function rules(): array
    {
        return [
            'estimate_hash' => ['required', 'string', 'exists:estimates,hash'],
            
            // User data
            'user_name' => ['required', 'string', 'max:255'],
            'user_email' => ['required', 'email', 'max:255'],
            'user_phone' => ['nullable', 'string', 'max:20'],
            
            // Company data
            'company_name' => ['required', 'string', 'max:255'],
            'company_document' => ['required', 'string', 'max:20'],
            'company_email' => ['nullable', 'email', 'max:255'],
            'company_phone' => ['nullable', 'string', 'max:20'],
            'company_address' => ['nullable', 'string', 'max:255'],
            'company_city' => ['nullable', 'string', 'max:100'],
            'company_state' => ['nullable', 'string', 'max:2'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_name.required' => 'Nome do usuário é obrigatório',
            'user_email.required' => 'Email do usuário é obrigatório',
            'user_email.email' => 'Email inválido',
            'company_name.required' => 'Nome da empresa é obrigatório',
            'company_document.required' => 'CNPJ/CPF é obrigatório',
        ];
    }
}
