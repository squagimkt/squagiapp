<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use App\Models\User;
use App\Models\Company;
use App\Models\Lead;

class StoreLeadRequest extends FormRequest
{
    private $duplicateConflicts = [];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => 'required|string|max:120',
            'last_name' => 'nullable|string|max:120',
            'email' => 'nullable|required_without_all:phone|email|max:190',
            'phone' => 'nullable|required_without_all:email|string|max:50',
            'stage_id' => 'required|exists:lead_stages,id',
            'source_id' => 'required|exists:lead_sources,id',
            'lead_cost' => 'nullable|numeric|min:0',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        // Check for duplicate email/phone
        $this->checkForDuplicates();
        
        // Add duplicate conflicts to validator errors
        if (!empty($this->duplicateConflicts)) {
            foreach ($this->duplicateConflicts as $conflict) {
                $validator->errors()->add($conflict['field'], $conflict['message']);
            }
        }
        
        parent::failedValidation($validator);
    }

    public function validated($key = null, $default = null)
    {
        // Check for duplicates before returning validated data
        $this->checkForDuplicates();
        
        // If we have conflicts, throw exception to prevent creation
        if (!empty($this->duplicateConflicts)) {
            $validator = $this->getValidatorInstance();
            foreach ($this->duplicateConflicts as $conflict) {
                $validator->errors()->add($conflict['field'], $conflict['message']);
            }
            throw new \Illuminate\Validation\ValidationException($validator);
        }
        
        return parent::validated($key, $default);
    }

    private function checkForDuplicates(): void
    {
        $this->duplicateConflicts = [];

        // ✅ VALIDAÇÃO 1: Verificar EMAIL em 3 tabelas diferentes
        if (!empty($this->email)) {
            $email = strtolower(trim($this->email));
            
            // 1️⃣ Check if email exists in users table
            if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                $this->duplicateConflicts[] = [
                    'field' => 'email',
                    'label' => 'Email',
                    'source' => 'users',
                    'message' => 'Este email já está registrado em usuários'
                ];
            } 
            // 2️⃣ Check if email exists in companies table (only if not in users)
            elseif (Company::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                $this->duplicateConflicts[] = [
                    'field' => 'email',
                    'label' => 'Email',
                    'source' => 'companies',
                    'message' => 'Este email já está registrado em empresas'
                ];
            }
            // 3️⃣ Check if email exists in leads table (only if not in users or companies)
            elseif (Lead::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                $this->duplicateConflicts[] = [
                    'field' => 'email',
                    'label' => 'Email',
                    'source' => 'leads',
                    'message' => 'Este email já está registrado em leads'
                ];
            }
        }

        // ✅ VALIDAÇÃO 2: Verificar TELEFONE em 3 tabelas diferentes
        if (!empty($this->phone)) {
            $phone = trim($this->phone);
            
            if (!empty($phone)) {
                // 1️⃣ Check if phone exists in users table
                if (User::where('phone', $phone)->exists()) {
                    $this->duplicateConflicts[] = [
                        'field' => 'phone',
                        'label' => 'Telefone',
                        'source' => 'users',
                        'message' => 'Este telefone já está registrado em usuários'
                    ];
                } 
                // 2️⃣ Check if phone exists in companies table (only if not in users)
                elseif (Company::where('phone', $phone)->exists()) {
                    $this->duplicateConflicts[] = [
                        'field' => 'phone',
                        'label' => 'Telefone',
                        'source' => 'companies',
                        'message' => 'Este telefone já está registrado em empresas'
                    ];
                }
                // 3️⃣ Check if phone exists in leads table (only if not in users or companies)
                elseif (Lead::where('phone', $phone)->exists()) {
                    $this->duplicateConflicts[] = [
                        'field' => 'phone',
                        'label' => 'Telefone',
                        'source' => 'leads',
                        'message' => 'Este telefone já está registrado em leads'
                    ];
                }
            }
        }
    }
}
