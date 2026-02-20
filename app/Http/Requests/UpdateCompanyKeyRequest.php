<?php

namespace App\Http\Requests;

use App\Models\CompanyKey;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCompanyKeyRequest extends FormRequest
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
        $type = $this->input('type') ?? $this->route('key')->type;
        // Use special update rules that allow empty password/credentials
        $typeRules = CompanyKey::getUpdateValidationRulesByType($type);

        return $typeRules;
    }

    /**
     * Prepare data for validation and storage.
     * Remove empty password/credentials to preserve existing values
     */
    protected function prepareForValidation(): void
    {
        // Get the key from route
        $key = $this->route('key');
        
        // If password is empty, remove it so it won't overwrite existing
        if ($this->filled('password') && !$this->input('password')) {
            $this->request->remove('password');
        }

        // For API type: merge with existing credentials to preserve empty fields
        if ($key->type === 'api' || $this->input('type') === 'api') {
            $newCredentials = $this->input('credentials', []);
            $existingCredentials = $key->credentials ?? [];
            
            // Merge: use new values if filled, otherwise keep existing
            $mergedCredentials = [];
            
            // Handle api_key
            if (!empty($newCredentials['api_key'])) {
                $mergedCredentials['api_key'] = $newCredentials['api_key'];
            } elseif (!empty($existingCredentials['api_key'])) {
                $mergedCredentials['api_key'] = $existingCredentials['api_key'];
            }
            
            // Handle api_secret
            if (!empty($newCredentials['api_secret'])) {
                $mergedCredentials['api_secret'] = $newCredentials['api_secret'];
            } elseif (!empty($existingCredentials['api_secret'])) {
                $mergedCredentials['api_secret'] = $existingCredentials['api_secret'];
            }
            
            // If no credentials to update, remove the field entirely to preserve
            if (empty($mergedCredentials)) {
                $this->request->remove('credentials');
            } else {
                $this->merge(['credentials' => $mergedCredentials]);
            }
        }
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
            'credentials.base_url.required' => 'A URL base da API é obrigatória.',
            'credentials.base_url.url' => 'A URL base deve ser uma URL válida.',
        ];
    }
}
