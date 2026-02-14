<?php

namespace App\Listeners;

use App\Events\LeadConverted;
use App\Models\Lead;
use App\Services\LeadConversionService;
use Illuminate\Support\Facades\DB;

class HandleLeadConversion
{
    protected LeadConversionService $conversionService;

    /**
     * Create the event listener.
     */
    public function __construct(LeadConversionService $conversionService)
    {
        $this->conversionService = $conversionService;
    }

    /**
     * Handle the event.
     */
    public function handle(LeadConverted $event): void
    {
        $lead = $event->lead;

        try {
            // 1. DELETE pending reminders (not sent yet)
            $this->deletePendingReminders($lead);

            // 2. CANCEL open estimates
            $this->cancelOpenEstimates($lead);

            // 3. CANCEL open invoices
            $this->cancelOpenInvoices($lead);

            // 4. Log the conversion action
            $this->logConversionAction($lead);
        } catch (\Exception $e) {
            \Log::error("Error during lead conversion: " . $e->getMessage(), [
                'lead_id' => $lead->id,
                'exception' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Delete all pending reminders (sent = 0)
     * Keep reminders that were already sent (sent = 1)
     */
    protected function deletePendingReminders(Lead $lead): void
    {
        $pendingReminders = $this->conversionService->getPendingReminders($lead);

        foreach ($pendingReminders as $reminder) {
            // Log the deletion in activity log before deleting
            DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    null,
                    'system',
                    'Sistema - Conversão de Lead',
                    null,
                    'deleted',
                    \App\Models\Reminder::class,
                    $reminder->id,
                    'reminder',
                    'Lembrete pendente deletado automaticamente na conversão do lead',
                    request()->ip(),
                    request()->userAgent(),
                    $lead->id,
                    now(),
                ]
            );

            $reminder->delete();
        }
    }

    /**
     * Cancel all open estimates (status = pending or draft)
     * Set their status to 'canceled'
     */
    protected function cancelOpenEstimates(Lead $lead): void
    {
        $openEstimates = $this->conversionService->getOpenEstimates($lead);

        foreach ($openEstimates as $estimate) {
            // Log the status change
            DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    null,
                    'system',
                    'Sistema - Conversão de Lead',
                    null,
                    'status_changed',
                    \App\Models\Estimate::class,
                    $estimate->id,
                    'estimate',
                    'Orçamento cancelado automaticamente na conversão do lead',
                    request()->ip(),
                    request()->userAgent(),
                    $lead->id,
                    now(),
                ]
            );

            // Create change log
            $log = \App\Models\ActivityLog::where('model_type', \App\Models\Estimate::class)
                ->where('model_id', $estimate->id)
                ->where('action', 'status_changed')
                ->latest()
                ->first();

            if ($log) {
                \App\Models\ActivityLogChange::create([
                    'activity_log_id' => $log->id,
                    'field_name' => 'status',
                    'old_value' => $estimate->status,
                    'new_value' => 'canceled',
                ]);
            }

            // Update the estimate status
            $estimate->update(['status' => 'canceled']);
        }
    }

    /**
     * Cancel all open invoices linked to the lead
     * Set their status to 'canceled'
     */
    protected function cancelOpenInvoices(Lead $lead): void
    {
        $openInvoices = $this->conversionService->getOpenInvoices($lead);

        foreach ($openInvoices as $invoice) {
            // Log the status change
            DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    null,
                    'system',
                    'Sistema - Conversão de Lead',
                    null,
                    'status_changed',
                    \App\Models\Invoice::class,
                    $invoice->id,
                    'invoice',
                    'Fatura cancelada automaticamente na conversão do lead',
                    request()->ip(),
                    request()->userAgent(),
                    $lead->id,
                    now(),
                ]
            );

            // Create change log
            $log = \App\Models\ActivityLog::where('model_type', \App\Models\Invoice::class)
                ->where('model_id', $invoice->id)
                ->where('action', 'status_changed')
                ->latest()
                ->first();

            if ($log) {
                \App\Models\ActivityLogChange::create([
                    'activity_log_id' => $log->id,
                    'field_name' => 'status',
                    'old_value' => $invoice->status,
                    'new_value' => 'canceled',
                ]);
            }

            // Update the invoice status
            $invoice->update(['status' => 'canceled']);
        }
    }

    /**
     * Log the conversion action in activity log
     */
    protected function logConversionAction(Lead $lead): void
    {
        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'status_changed',
                \App\Models\Lead::class,
                $lead->id,
                'lead',
                'Lead convertido em cliente',
                request()->ip(),
                request()->userAgent(),
                $lead->id,
                now(),
            ]
        );
    }
}
