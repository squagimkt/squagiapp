<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class AcceptEstimateWithDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Public request
    }

    protected function failedValidation(Validator $validator)
    {
        // Log the failed validation
        \Log::error('AcceptEstimate Validation Failed', [
            'errors' => $validator->errors()->toArray(),
            'data' => $this->all(),
        ]);

        throw new HttpResponseException(response()->json([
            'message' => 'Validação falhou',
            'errors' => $validator->errors(),
        ], 422));
    }

    public function rules(): array
    {
        return [
            'estimate_hash' => ['required', 'string', 'exists:estimates,hash'],
            
            // User data
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            
            // Company data
            'company_name' => ['required', 'string', 'max:255'],
            'company_document' => ['required', 'string', 'max:20'],
            'company_email' => ['nullable', 'email', 'max:255'],
            'company_phone' => ['nullable', 'string', 'max:20'],
            'company_niche' => ['nullable', 'string', 'max:255'],
            'company_state' => ['required', 'string', 'max:100'],
            'company_city' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'estimate_hash.required' => 'Hash do orçamento é obrigatório',
            'estimate_hash.exists' => 'Orçamento não encontrado',
            'first_name.required' => 'Primeiro nome é obrigatório',
            'email.required' => 'Email é obrigatório',
            'email.email' => 'Email inválido',
            'company_name.required' => 'Nome da empresa é obrigatório',
            'company_document.required' => 'CNPJ/CPF da empresa é obrigatório',
            'company_state.required' => 'Estado da empresa é obrigatório',
            'company_city.required' => 'Cidade da empresa é obrigatória',
        ];
    }
}
