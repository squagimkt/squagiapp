<?php

namespace App\Http\Requests;

use App\Models\CompanyKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompanyKeyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $type = $this->input('type');
        
        \Log::debug('StoreCompanyKeyRequest::rules()', [
            'type_input' => $type,
            'all_data' => $this->all(),
        ]);
        
        $typeRules = CompanyKey::getValidationRulesByType($type);

        return array_merge([
            'idempotency_key' => 'nullable|string|max:255',
            'type' => 'required|in:simple,ftps,ssh,smtp,api,database',
            'description' => 'nullable|string|max:5000',
        ], $typeRules);
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'type.required' => 'O tipo de credencial é obrigatório.',
            'type.in' => 'O tipo selecionado é inválido.',
            'host.required' => 'O host/URL é obrigatório para este tipo.',
            'host.url' => 'O host deve ser uma URL válida.',
            'port.required' => 'A porta é obrigatória para este tipo.',
            'port.integer' => 'A porta deve ser um número válido.',
            'port.min' => 'A porta deve ser maior que 0.',
            'port.max' => 'A porta deve ser menor que 65536.',
            'login.required' => 'O login/usuário é obrigatório para este tipo.',
            'password.required' => 'A senha é obrigatória para este tipo.',
            'credentials.required' => 'As credenciais são obrigatórias para este tipo.',
            'credentials.array' => 'As credenciais devem ser um objeto válido.',
            'credentials.api_key.required' => 'A chave da API é obrigatória.',
            'credentials.api_secret.required' => 'O secret da API é obrigatório.',
        ];
    }
}
