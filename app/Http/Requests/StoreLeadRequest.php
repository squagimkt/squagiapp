<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use App\Models\User;
use App\Models\Company;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => 'required|string|max:120',
            'last_name' => 'nullable|string|max:120',
            'email' => 'nullable|email|max:190',
            'whatsapp' => 'nullable|string|max:50',
            'phone' => 'nullable|string|max:50',
            'stage_id' => 'required|exists:lead_stages,id',
            'notes' => 'nullable|string',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        // Check for duplicate email/phone before throwing validation exception
        $this->checkForDuplicates();
        parent::failedValidation($validator);
    }

    public function validated($key = null, $default = null)
    {
        // Check for duplicates before returning validated data
        $this->checkForDuplicates();
        return parent::validated($key, $default);
    }

    private function checkForDuplicates(): void
    {
        $conflicts = [];

        // Check email in users and companies
        if (!empty($this->email)) {
            $email = strtolower(trim($this->email));
            
            // Check if email exists in users table
            if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                $conflicts[] = [
                    'field' => 'email',
                    'label' => 'Email',
                    'message' => 'Este email já está registrado em usuários'
                ];
            }

            // Check if email exists in companies table
            if (Company::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                $conflicts[] = [
                    'field' => 'email',
                    'label' => 'Email',
                    'message' => 'Este email já está registrado em empresas'
                ];
            }
        }

        // Check phone (whatsapp) in users and companies
        if (!empty($this->whatsapp) || !empty($this->phone)) {
            $phone = trim($this->whatsapp ?: $this->phone);
            
            if (!empty($phone)) {
                // Check if phone exists in users table
                if (User::where('phone', $phone)->exists()) {
                    $conflicts[] = [
                        'field' => 'phone',
                        'label' => 'Telefone',
                        'message' => 'Este telefone já está registrado em usuários'
                    ];
                }

                // Check if phone exists in companies table
                if (Company::where('phone', $phone)->exists()) {
                    $conflicts[] = [
                        'field' => 'phone',
                        'label' => 'Telefone',
                        'message' => 'Este telefone já está registrado em empresas'
                    ];
                }
            }
        }

        // If there are conflicts, throw validation exception
        if (!empty($conflicts)) {
            throw ValidationException::withMessages([
                'duplicate_conflict' => [
                    'message' => 'Dados já existem no sistema',
                    'conflicts' => $conflicts
                ]
            ])->errorBag('conflicts');
        }
    }
}
