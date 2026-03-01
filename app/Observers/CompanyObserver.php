<?php

namespace App\Observers;

use App\Models\Company;
use Illuminate\Support\Facades\DB;

class CompanyObserver
{
    public function created(Company $company)
    {
        $companyFromDb = Company::find($company->id);
        $leadId = $companyFromDb ? $companyFromDb->lead_id : $company->lead_id;
        
        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'created',
                Company::class,
                $company->id,
                'company',
                'Empresa criada: ' . $company->name,
                request()->ip(),
                request()->userAgent(),
                $leadId,
                now(),
            ]
        );
    }

    public function updated(Company $company)
    {
        $companyFromDb = Company::find($company->id);
        $leadId = $companyFromDb ? $companyFromDb->lead_id : $company->lead_id;
        
        $changes = $company->getChanges();
        $changesList = [];

        $fieldNames = [
            'name' => 'Nome',
            'document' => 'CNPJ/CPF',
            'email' => 'Email',
            'phone' => 'Telefone',
            'street' => 'Rua',
            'number' => 'Número',
            'city' => 'Cidade',
            'state' => 'Estado',
            'zip_code' => 'CEP',
            'complement' => 'Complemento',
            'contact_person' => 'Pessoa Contato',
            'asaas_customer_id' => 'ID Asaas',
        ];

        foreach ($changes as $field => $newValue) {
            if ($field !== 'updated_at') {
                $fieldName = $fieldNames[$field] ?? ucfirst(str_replace('_', ' ', $field));
                $changesList[] = "$fieldName alterado";
            }
        }

        $description = 'Empresa atualizada: ' . $company->name;
        if (!empty($changesList)) {
            $description .= ' (' . implode(', ', $changesList) . ')';
        }

        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'updated',
                Company::class,
                $company->id,
                'company',
                $description,
                request()->ip(),
                request()->userAgent(),
                $leadId,
                now(),
            ]
        );
    }

    public function deleted(Company $company)
    {
        $leadId = $company->lead_id;
        
        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'deleted',
                Company::class,
                $company->id,
                'company',
                'Empresa deletada: ' . $company->name,
                request()->ip(),
                request()->userAgent(),
                $leadId,
                now(),
            ]
        );
    }
}