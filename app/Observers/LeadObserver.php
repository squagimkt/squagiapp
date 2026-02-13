<?php

namespace App\Observers;

use App\Models\Lead;
use App\Models\ActivityLog;
use App\Models\ActivityLogChange;
use Illuminate\Support\Facades\DB;

class LeadObserver
{
    public function created(Lead $lead)
    {
        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'created',
                Lead::class,
                $lead->id,
                'lead',
                'Lead criado: ' . $lead->first_name . ' ' . $lead->last_name,
                request()->ip(),
                request()->userAgent(),
                $lead->id,
                now(),
            ]
        );
    }

    public function updated(Lead $lead)
    {
        // Get the actual changes using getDirty() and original values
        $changes = $lead->getDirty();
        
        if (empty($changes)) {
            return;
        }

        // Mapa de campos legíveis com labels descritivas
        $fieldNames = [
            'first_name' => 'Nome',
            'last_name' => 'Sobrenome',
            'email' => 'Email',
            'phone' => 'Telefone',
            'stage_id' => 'Etapa',
            'source_id' => 'Fonte',
            'documento' => 'CPF/CNPJ',
            'company_name' => 'Nome da empresa',
            'company_document' => 'CPF/CNPJ da empresa',
            'company_email' => 'Email da empresa',
            'company_phone' => 'Telefone da empresa',
            'company_niche' => 'Nicho da empresa',
            'company_country' => 'País da empresa',
            'company_state' => 'Estado da empresa',
            'company_city' => 'Cidade da empresa',
            'street' => 'Rua',
            'number' => 'Número',
            'city' => 'Cidade',
            'state' => 'Estado',
            'zipe_code' => 'CEP',
            'complement' => 'Complemento',
        ];

        // Create the activity log record
        $log = ActivityLog::create([
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'user_name' => auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
            'company_id' => auth()->user()?->company_id,
            'action' => 'updated',
            'model_type' => Lead::class,
            'model_id' => $lead->id,
            'category' => 'lead',
            'description' => 'Lead atualizado: ' . $lead->first_name . ' ' . $lead->last_name,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'lead_id' => $lead->id,  // IMPORTANT: This is used for filtering in historical
        ]);

        // Create ActivityLogChange records for each changed field
        foreach ($changes as $field => $newValue) {
            if ($field !== 'updated_at' && $field !== 'created_at') {
                $oldValue = $lead->getOriginal($field);
                $fieldName = $fieldNames[$field] ?? ucfirst(str_replace('_', ' ', $field));
                
                ActivityLogChange::create([
                    'activity_log_id' => $log->id,
                    'field_name' => $fieldName,
                    'old_value' => $oldValue,
                    'new_value' => $newValue,
                ]);
            }
        }
    }

    public function deleted(Lead $lead)
    {
        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'deleted',
                Lead::class,
                $lead->id,
                'lead',
                'Lead deletado: ' . $lead->first_name . ' ' . $lead->last_name,
                request()->ip(),
                request()->userAgent(),
                $lead->id,
                now(),
            ]
        );
    }
}
