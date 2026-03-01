<?php

namespace App\Listeners;

use App\Events\InvoicePaid;
use App\Models\Service;
use Illuminate\Support\Facades\Log;

class UpdateServiceStatusWhenInvoicePaid
{
    /**
     * Handle the event.
     */
    public function handle(InvoicePaid $event): void
    {
        try {
            $invoice = $event->invoice;

            // Verificar se é uma fatura 50/50 mestre (não é filha)
            if ($invoice->type !== '50/50' || $invoice->parent_invoice_id !== null) {
                return;
            }

            // Verificar se tem um serviço vinculado
            if (!$invoice->service_id) {
                Log::info('Fatura 50/50 paga mas sem serviço vinculado', [
                    'invoice_id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                ]);
                return;
            }

            // Buscar o serviço
            $service = Service::find($invoice->service_id);
            if (!$service) {
                Log::warning('Fatura 50/50 tem service_id inválido', [
                    'invoice_id' => $invoice->id,
                    'service_id' => $invoice->service_id,
                ]);
                return;
            }

            // ✅ Verificar se o serviço está em "waiting_payment" antes de atualizar
            if ($service->status !== 'waiting_payment') {
                Log::info('Serviço não está em waiting_payment, pulando atualização', [
                    'service_id' => $service->id,
                    'current_status' => $service->status,
                    'invoice_id' => $invoice->id,
                ]);
                return;
            }

            // Atualizar status do serviço para "pending"
            $oldStatus = $service->status;
            $service->update(['status' => 'pending']);

            // Atualizar status do service_logo também, se existir
            if ($service->logoDetails) {
                $service->logoDetails()->update(['status' => 'pending']);
            }

            // Atualizar status do service_art também, se existir
            if ($service->artDetails) {
                $service->artDetails()->update(['status' => 'pending']);
            }

            // Log activity
            $service->logActivity('service_status_updated_by_invoice_payment', [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'old_status' => $oldStatus,
                'new_status' => 'pending',
                'trigger' => 'invoice_50_50_paid',
            ]);

            Log::info('Status do serviço atualizado para "pending" - Fatura 50/50 paga', [
                'service_id' => $service->id,
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'old_status' => $oldStatus,
                'new_status' => 'pending',
            ]);

        } catch (\Exception $e) {
            Log::error('Erro ao atualizar status do serviço após pagamento da fatura 50/50', [
                'invoice_id' => $event->invoice->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
