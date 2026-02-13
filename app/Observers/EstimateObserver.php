<?php

namespace App\Observers;

use App\Models\Estimate;
use Illuminate\Support\Facades\DB;

class EstimateObserver
{
    public function created(Estimate $estimate)
    {
        $estimateFromDb = Estimate::find($estimate->id);
        $leadId = $estimateFromDb ? $estimateFromDb->lead_id : $estimate->lead_id;
        
        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'created',
                Estimate::class,
                $estimate->id,
                'estimate',
                'Orçamento criado: ORC-' . $estimate->id . ' - Status: ' . ($estimate->status ?? 'pendente'),
                request()->ip(),
                request()->userAgent(),
                $leadId,
                now(),
            ]
        );
    }

    public function updated(Estimate $estimate)
    {
        $estimateFromDb = Estimate::find($estimate->id);
        $leadId = $estimateFromDb ? $estimateFromDb->lead_id : $estimate->lead_id;
        
        $changes = $estimate->getChanges();
        $description = 'Orçamento atualizado: ORC-' . $estimate->id;
        
        if (array_key_exists('status', $changes)) {
            $description .= ' - Status alterado para: ' . $estimate->status;
        }

        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'updated',
                Estimate::class,
                $estimate->id,
                'estimate',
                $description,
                request()->ip(),
                request()->userAgent(),
                $leadId,
                now(),
            ]
        );
    }

    public function deleted(Estimate $estimate)
    {
        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'deleted',
                Estimate::class,
                $estimate->id,
                'estimate',
                'Orçamento deletado: ORC-' . $estimate->id,
                request()->ip(),
                request()->userAgent(),
                $estimate->lead_id,
                now(),
            ]
        );
    }
}
