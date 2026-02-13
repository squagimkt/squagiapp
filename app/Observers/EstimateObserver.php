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
                $this->formatEstimateDescription($estimate, 'created'),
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
        
        // Filter out internal fields that should not be logged
        $ignoredFields = ['accepted_at', 'rejected_at', 'updated_at', 'created_at', 'invoice_id'];
        $changes = array_filter($changes, function ($key) use ($ignoredFields) {
            return !in_array($key, $ignoredFields);
        }, ARRAY_FILTER_USE_KEY);
        
        // If no relevant changes, skip logging
        if (empty($changes)) {
            return;
        }
        
        // Check if ONLY status was changed - if so, use professional format. If other fields changed, that's "Atualizado"
        $isOnlyStatusChange = count($changes) === 1 && isset($changes['status']);
        
        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                $isOnlyStatusChange ? 'status_changed' : 'updated',
                Estimate::class,
                $estimate->id,
                'estimate',
                $this->formatEstimateDescription($estimate, $isOnlyStatusChange ? 'status_changed' : 'updated'),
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
                $this->formatEstimateDescription($estimate, 'deleted'),
                request()->ip(),
                request()->userAgent(),
                $estimate->lead_id,
                now(),
            ]
        );
    }

    /**
     * Format estimate description for activity log
     */
    private function formatEstimateDescription(Estimate $estimate, string $action): string
    {
        $status = $this->translateStatus($estimate->status ?? 'pendente');
        $duedate = $estimate->duedate
            ? \Carbon\Carbon::parse($estimate->duedate)->format('d/m/Y')
            : '-';
        $value = $estimate->total
            ? 'R$ ' . number_format($estimate->total, 2, ',', '.')
            : '-';

        $actionText = match($action) {
            'created' => 'criado',
            'updated' => 'atualizado',
            'deleted' => 'deletado',
            default => 'modificado'
        };

        return "ORC-{$estimate->id}\nStatus: {$status}\nVencimento: {$duedate}\nValor: {$value}";
    }

    /**
     * Translate estimate status to Portuguese
     */
    private function translateStatus(?string $status): string
    {
        $statuses = [
            'pending' => 'Pendente',
            'pendente' => 'Pendente',
            'sent' => 'Enviado',
            'enviado' => 'Enviado',
            'accepted' => 'Aceito',
            'aceito' => 'Aceito',
            'rejected' => 'Rejeitado',
            'rejeitado' => 'Rejeitado',
            'expired' => 'Expirado',
            'expirado' => 'Expirado',
            'invoiced' => 'Faturado',
            'faturado' => 'Faturado',
        ];

        return $statuses[strtolower($status ?? 'pendente')] ?? ucfirst($status ?? 'Pendente');
    }
}

