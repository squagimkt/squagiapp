<?php

namespace App\Listeners;

use App\Events\InvoicePaymentCreated;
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
     */
    protected function updateInvoiceSilently(Invoice $invoice): void
    {
        try {
            // Desabilitar disparo de eventos
            Invoice::withoutEvents(function () use ($invoice) {
                $service = new InvoiceService();
                $service->updateInvoiceStatus($invoice);
            });
        } catch (\Exception $e) {
            Log::warning('Erro ao atualizar status da fatura silenciosamente', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
