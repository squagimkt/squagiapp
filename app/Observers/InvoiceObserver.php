<?php

namespace App\Observers;

use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

class InvoiceObserver
{
    public function created(Invoice $invoice)
    {
        $invoiceFromDb = Invoice::find($invoice->id);
        $leadId = $invoiceFromDb ? $invoiceFromDb->lead_id : $invoice->lead_id;
        
        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'created',
                Invoice::class,
                $invoice->id,
                'invoice',
                $this->formatInvoiceDescription($invoice, 'created'),
                request()->ip(),
                request()->userAgent(),
                $leadId,
                now(),
            ]
        );
    }

    public function updated(Invoice $invoice)
    {
        $invoiceFromDb = Invoice::find($invoice->id);
        $leadId = $invoiceFromDb ? $invoiceFromDb->lead_id : $invoice->lead_id;
        
        $changes = $invoice->getChanges();
        
        // Filter out internal fields that should not be logged
        $ignoredFields = ['updated_at', 'created_at', 'idempotency_lock_at'];
        $changes = array_filter($changes, function ($key) use ($ignoredFields) {
            return !in_array($key, $ignoredFields);
        }, ARRAY_FILTER_USE_KEY);
        
        // If no relevant changes, skip logging
        if (empty($changes)) {
            return;
        }

        // ===== AUTOMATIC LEAD CONVERSION TRIGGER =====
        // Check if status changed to 'paid' - if so, check for lead conversion
        if (isset($changes['status']) && $invoice->status === 'paid') {
            $this->checkAndConvertLead($invoice);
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
                Invoice::class,
                $invoice->id,
                'invoice',
                $this->formatInvoiceDescription($invoice, $isOnlyStatusChange ? 'status_changed' : 'updated'),
                request()->ip(),
                request()->userAgent(),
                $leadId,
                now(),
            ]
        );
    }

    public function deleted(Invoice $invoice)
    {
        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'deleted',
                Invoice::class,
                $invoice->id,
                'invoice',
                $this->formatInvoiceDescription($invoice, 'deleted'),
                request()->ip(),
                request()->userAgent(),
                $invoice->lead_id,
                now(),
            ]
        );
    }

    /**
     * Format invoice description for activity log
     */
    private function formatInvoiceDescription(Invoice $invoice, string $action): string
    {
        $status = $this->translateStatus($invoice->status ?? 'aberta');
        $duedate = $invoice->duedate
            ? \Carbon\Carbon::parse($invoice->duedate)->format('d/m/Y')
            : '-';
        $value = $invoice->value
            ? 'R$ ' . number_format($invoice->value, 2, ',', '.')
            : '-';

        return "#$invoice->id\nStatus: {$status}\nVencimento: {$duedate}\nValor: {$value}";
    }

    /**
     * Translate invoice status to Portuguese
     */
    private function translateStatus(?string $status): string
    {
        $statuses = [
            'open' => 'Aberta',
            'aberta' => 'Aberta',
            'pending' => 'Pendente',
            'pendente' => 'Pendente',
            'paid' => 'Paga',
            'paga' => 'Paga',
            'partial' => 'Parcial',
            'parcial' => 'Parcial',
            'overdue' => 'Vencida',
            'vencida' => 'Vencida',
            'cancelled' => 'Cancelada',
            'cancelada' => 'Cancelada',
        ];

        return $statuses[strtolower($status ?? 'aberta')] ?? ucfirst($status ?? 'Aberta');
    }

    /**
     * Check if a lead should be converted when invoice is marked as paid
     * A lead is converted when it has company_id and at least one paid invoice
     */
    private function checkAndConvertLead(Invoice $invoice): void
    {
        // Only process if invoice is linked to a lead
        if (!$invoice->lead_id) {
            return;
        }

        try {
            $lead = \App\Models\Lead::find($invoice->lead_id);
            
            if (!$lead) {
                return;
            }

            // Check if lead has company_id
            if (!$lead->company_id) {
                return;
            }

            // Check if already converted
            if ($lead->converted) {
                return;
            }

            // Now check if meets conversion criteria
            $conversionService = app(\App\Services\LeadConversionService::class);
            
            if ($conversionService->meetsConversionCriteria($lead)) {
                $conversionService->convertLead($lead);
            }
        } catch (\Exception $e) {
            \Log::error('Error during automatic lead conversion: ' . $e->getMessage(), [
                'invoice_id' => $invoice->id,
                'lead_id' => $invoice->lead_id,
                'exception' => $e->getTraceAsString(),
            ]);
        }
    }
}

