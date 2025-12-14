<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use App\Models\User;
use App\Models\Company;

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
        
        // If we have duplicate conflicts and this is a JSON request, include them in the response
        if (!empty($this->duplicateConflicts) && ($this->wantsJson() || $this->isJson())) {
            $exception = ValidationException::withMessages(
                array_merge(
                    $validator->messages()->toArray(),
                    $this->buildConflictMessages()
                )
            );
            throw $exception->response(
                response()->json([
                    'message' => 'Dados já existem no sistema',
                    'errors' => array_merge(
                        $validator->messages()->toArray(),
                        $this->buildConflictMessages()
                    ),
                    'conflicts' => $this->duplicateConflicts
                ], 422)
            );
        }
        
        parent::failedValidation($validator);
    }

    public function validated($key = null, $default = null)
    {
        // Check for duplicates before returning validated data
        $this->checkForDuplicates();
        
        // If we have conflicts, throw exception
        if (!empty($this->duplicateConflicts)) {
            if ($this->wantsJson() || $this->isJson()) {
                $exception = ValidationException::withMessages($this->buildConflictMessages());
                throw $exception->response(
                    response()->json([
                        'message' => 'Dados já existem no sistema',
                        'errors' => $this->buildConflictMessages(),
                        'conflicts' => $this->duplicateConflicts
                    ], 422)
                );
            } else {
                throw ValidationException::withMessages($this->buildConflictMessages());
            }
        }
        
        return parent::validated($key, $default);
    }

    private function checkForDuplicates(): void
    {
        $this->duplicateConflicts = [];

        // Check email in users and companies
        if (!empty($this->email)) {
            $email = strtolower(trim($this->email));
            
            // Check if email exists in users table
            if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                $this->duplicateConflicts[] = [
                    'field' => 'email',
                    'label' => 'Email',
                    'source' => 'users',
                    'message' => 'Este email já está registrado em usuários'
                ];
            } else {
                // Check if email exists in companies table (only if not in users)
                if (Company::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                    $this->duplicateConflicts[] = [
                        'field' => 'email',
                        'label' => 'Email',
                        'source' => 'companies',
                        'message' => 'Este email já está registrado em empresas'
                    ];
                }
            }
        }

        // Check phone (whatsapp) in users and companies
        if (!empty($this->whatsapp) || !empty($this->phone)) {
            $phone = trim($this->whatsapp ?: $this->phone);
            
            if (!empty($phone)) {
                // Check if phone exists in users table
                if (User::where('phone', $phone)->exists()) {
                    $this->duplicateConflicts[] = [
                        'field' => 'phone',
                        'label' => 'Telefone',
                        'source' => 'users',
                        'message' => 'Este telefone já está registrado em usuários'
                    ];
                } else {
                    // Check if phone exists in companies table (only if not in users)
                    if (Company::where('phone', $phone)->exists()) {
                        $this->duplicateConflicts[] = [
                            'field' => 'phone',
                            'label' => 'Telefone',
                            'source' => 'companies',
                            'message' => 'Este telefone já está registrado em empresas'
                        ];
                    }
                }
            }
        }
    }

    private function buildConflictMessages(): array
    {
        $messages = [];
        foreach ($this->duplicateConflicts as $conflict) {
            $messages[$conflict['field']] = [$conflict['message']];
        }
        return $messages;
    }
}
