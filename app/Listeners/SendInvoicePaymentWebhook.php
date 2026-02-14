<?php

namespace App\Listeners;

use App\Events\InvoicePaymentCreated;
use App\Events\InvoicePaid;
use App\Models\Invoice;
use App\Services\Webhooks\WebhookDispatcher;
use App\Services\InvoiceService;
use Illuminate\Support\Facades\Log;

class SendInvoicePaymentWebhook
{
    public function __construct(
        protected WebhookDispatcher $dispatcher
    ) {
    }

    public function handle(InvoicePaymentCreated $event): void
    {
        try {
            $invoicePayment = $event->invoicePayment;
            $invoice = $invoicePayment->invoice;

            if (!$invoice) {
                Log::warning('Pagamento de fatura sem fatura associada', [
                    'payment_id' => $invoicePayment->id,
                ]);
                return;
            }

            // Verificar se webhook já foi enviado
            if ($invoicePayment->webhook_sent) {
                Log::info('Webhook de pagamento já foi enviado', [
                    'payment_id' => $invoicePayment->id,
                ]);
                return;
            }

            // Atualizar status da fatura SILENCIOSAMENTE (sem disparar webhooks)
            $this->updateInvoiceSilently($invoice);

            // Recarregar fatura com dados atualizados
            $invoice->refresh();
            $invoicePayment->refresh();

            // Carregar payments completo
            $invoice->load('payments');

            // Construir payload do pagamento com informações da fatura ATUALIZADA
            $payload = WebhookDispatcher::buildInvoicePaymentPayload($invoicePayment, $invoice);

            // Disparar webhook único (single)
            $this->dispatcher->dispatch(
                eventKey: 'payment.created',
                entityType: 'payment',
                entityId: $invoicePayment->id,
                payload: $payload
            );

            // Marcar como enviado
            $invoicePayment->update([
                'webhook_sent' => true,
                'webhook_sent_at' => now(),
            ]);

            Log::info('Webhook de pagamento enviado com sucesso', [
                'payment_id' => $invoicePayment->id,
                'invoice_id' => $invoice->id,
                'amount' => $invoicePayment->value,
            ]);

        } catch (\Exception $e) {
            Log::error('Erro ao enviar webhook de pagamento', [
                'payment_id' => $event->invoicePayment->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Atualizar status da fatura sem disparar webhooks (silent update)
     * Mas dispara o evento InvoicePaid se a fatura foi completamente paga
     */
    protected function updateInvoiceSilently(Invoice $invoice): void
    {
        try {
            $wasPaid = $invoice->status === 'paid';
            
            // Desabilitar disparo de eventos
            Invoice::withoutEvents(function () use ($invoice) {
                $service = new InvoiceService();
                // Pass dispatchEvent = false to prevent duplicate dispatch
                $service->updateInvoiceStatus($invoice, false);
            });
            
            // Recarregar para ter dados atualizados
            $invoice->refresh();
            
            // Se a fatura acabou de ser paga, dispara o evento InvoicePaid manualmente UMA ÚNICA VEZ
            if (!$wasPaid && $invoice->status === 'paid') {
                Log::info("📤 Disparando InvoicePaid manualmente para Invoice #{$invoice->id} (pagamento registrado)");
                
                // Ensure lead conversion will happen if applicable
                if ($invoice->lead_id) {
                    Log::info("🔄 Lead conversion will be attempted for Lead #{$invoice->lead_id}", [
                        'invoice_id' => $invoice->id,
                        'lead_status' => 'pending_conversion'
                    ]);
                }
                
                InvoicePaid::dispatch($invoice);
            }
        } catch (\Exception $e) {
            Log::warning('Erro ao atualizar status da fatura silenciosamente', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
