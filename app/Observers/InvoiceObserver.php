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
                'Fatura criada: #' . $invoice->id . ' - Status: ' . ($invoice->status ?? 'aberta'),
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
        $description = 'Fatura atualizada: #' . $invoice->id;
        
        if (array_key_exists('status', $changes)) {
            $description .= ' - Status alterado para: ' . $invoice->status;
        }

        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'updated',
                Invoice::class,
                $invoice->id,
                'invoice',
                $description,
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
                'Fatura deletada: #' . $invoice->id,
                request()->ip(),
                request()->userAgent(),
                $invoice->lead_id,
                now(),
            ]
        );
    }
}
