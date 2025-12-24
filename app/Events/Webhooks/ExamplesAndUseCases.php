<?php

namespace App\Events\Webhooks;

/**
 * Exemplo de como usar Webhooks com Pagamentos
 * 
 * Este arquivo documenta como disparar eventos de pagamento
 * nos controllers existentes de Payment.
 */

// EXEMPLO 1: Em InvoicePaymentController::store()
class PaymentExampleController
{
    public function storePayment()
    {
        // Criar pagamento
        $payment = InvoicePayment::create([
            'invoice_id' => $invoice->id,
            'amount' => 1500.00,
            'payment_method' => 'pix',
            'paid_at' => now(),
            'status' => 'completed',
        ]);

        // Disparar webhook de pagamento recebido
        $payment->dispatchPaymentReceivedEvent();
        
        // n8n receberá:
        // {
        //   "event": "payment.received",
        //   "timestamp": "2025-12-23T10:30:45Z",
        //   "entity_type": "Payment",
        //   "entity_id": 1,
        //   "webhook_id": "01ARZ3NDEKTSV4RRFFQ69G5FAV",
        //   "data": {
        //     "id": 1,
        //     "amount": 1500.00,
        //     "status": "completed",
        //     "paid_at": "2025-12-23T10:30:45Z",
        //     "payment_method": "pix",
        //     "payable_type": "Invoice",
        //     "payable_id": 123,
        //     "related_data": {
        //       "id": 123,
        //       "number": "INV-001",
        //       "status": "pending",
        //       "amount": 1500.00,
        //       "company": { /* ... */ },
        //       "items": [ /* ... */ ],
        //       "payments": [ /* ... */ ]
        //     }
        //   }
        // }
    }
}

// EXEMPLO 2: Erro no pagamento
class PaymentErrorExample
{
    public function handlePaymentError()
    {
        $payment = InvoicePayment::create([
            'invoice_id' => $invoice->id,
            'amount' => 1500.00,
            'payment_method' => 'credit_card',
            'status' => 'failed',
            'error_message' => 'Cartão recusado',
        ]);

        // Disparar webhook de falha
        $payment->dispatchPaymentFailedEvent();
        
        // n8n pode:
        // - Enviar email ao cliente informando falha
        // - Criar ticket no suporte
        // - Adicionar a um workflow de retry
    }
}

// EXEMPLO 3: Webhook de Estimativa aceita (convertida em Fatura)
class EstimateToInvoiceExample
{
    public function acceptEstimate()
    {
        $estimate = Estimate::find(1);
        
        // Criar fatura a partir do orçamento
        $invoice = Invoice::create([
            'lead_id' => $estimate->lead_id,
            'company_id' => $estimate->company_id,
            'number' => Invoice::generateNumber(),
            'total' => $estimate->total,
            'duedate' => now()->addDays(30),
            'status' => 'pending',
        ]);

        // Copiar itens
        foreach ($estimate->items as $item) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ]);
        }

        // Atualizar status do orçamento
        $estimate->update(['status' => 'accepted']);
        // Dispara EstimateUpdated automaticamente via trait!

        // n8n receberá 2 eventos:
        // 1. estimate.updated (com status = 'accepted')
        // 2. invoice.created (nova fatura)
    }
}

// EXEMPLO 4: Webhook com Asaas Integration
class AsaasPaymentExample
{
    /**
     * Quando Asaas envia webhook de pagamento confirmado
     * Este webhook é recebido em uma rota separada
     */
    public function handleAsaasWebhook(Request $request)
    {
        $payload = $request->all();
        
        if ($payload['event'] === 'PAYMENT_RECEIVED') {
            // Buscar ou criar payment
            $payment = InvoicePayment::updateOrCreate(
                ['asaas_payment_id' => $payload['id']],
                [
                    'invoice_id' => $invoice->id,
                    'amount' => $payload['value'],
                    'paid_at' => now(),
                    'payment_method' => 'asaas',
                    'status' => 'completed',
                ]
            );

            // Disparar nosso webhook
            $payment->dispatchPaymentReceivedEvent();
            
            // n8n receberá e poderá:
            // - Atualizar CRM
            // - Enviar recibo por email
            // - Iniciar workflow de entrega
            // - Atualizar status no ERP
        }
    }
}

// EXEMPLO 5: Construir payload customizado
class CustomPayloadExample
{
    public function dispatchWithCustomData()
    {
        $invoice = Invoice::find(1);
        $payment = InvoicePayment::find(1);
        
        // Usar o dispatcher diretamente
        $dispatcher = app(\App\Services\Webhooks\WebhookDispatcher::class);
        
        // Build payload customizado
        $payload = [
            // Dados padrão
            ...$dispatcher::buildInvoicePayload($invoice),
            
            // Dados adicionais customizados
            'payment_info' => [
                'amount' => $payment->amount,
                'method' => $payment->payment_method,
                'paid_at' => $payment->paid_at,
            ],
            'client_reference' => 'REF-12345',
            'custom_field_1' => 'valor',
        ];

        // Disparar
        $dispatcher->dispatch(
            eventKey: 'invoice.payment_received',
            entityType: 'Invoice',
            entityId: $invoice->id,
            payload: $payload
        );
    }
}

// EXEMPLO 6: Filtrar eventos por status
class ConditionalWebhookExample
{
    public function handleInvoiceUpdate()
    {
        $invoice = Invoice::find(1);
        $oldStatus = $invoice->getOriginal('status');
        $newStatus = $invoice->status;

        // Só disparar webhook se status realmente mudou
        if ($oldStatus !== $newStatus) {
            event(new InvoiceUpdated($invoice));
            
            // Também pode disparar evento customizado
            if ($newStatus === 'paid') {
                event(new PaymentReceived($invoice));
            }
        }
    }
}

// EXEMPLO 7: Monitorar webhooks no dashboard
class WebhookMonitoringExample
{
    public function getMetrics()
    {
        $webhooks = Webhook::with('logs')->get();

        return $webhooks->map(fn($webhook) => [
            'name' => $webhook->name,
            'status' => $webhook->status,
            'stats' => $webhook->getDeliveryStats(),
            'recent_logs' => $webhook->getRecentLogs(5)->map(fn($log) => [
                'event' => $log->event,
                'status' => $log->status,
                'created_at' => $log->created_at,
            ]),
        ]);
    }
}

// EXEMPLO 8: Reprocessar webhook falhado
class RetryFailedWebhookExample
{
    public function retryLog()
    {
        $log = WebhookLog::find(1);
        
        // Se status é 'failed' e tentativas < max
        if ($log->status === 'failed' && $log->attempt < $log->webhook->max_retries) {
            $log->retry();
            
            // Dispatcher irá processar na próxima execução de:
            // php artisan webhooks:retry
        }
    }
}

/**
 * RESUMO DOS FLUXOS
 * 
 * 1. FATURA CRIADA
 *    Controller::store() → Invoice created
 *    ↓ (Observer) 
 *    InvoiceCreated event
 *    ↓ (Listener)
 *    DispatchWebhook::handle()
 *    ↓ (Dispatcher)
 *    POST to webhook URL
 *    ↓
 *    n8n recebe e processa
 * 
 * 2. PAGAMENTO RECEBIDO
 *    PaymentController::store()
 *    ↓
 *    $payment->dispatchPaymentReceivedEvent()
 *    ↓ (Event)
 *    PaymentReceived event
 *    ↓ (Listener)
 *    DispatchWebhook::handle()
 *    ↓
 *    n8n: enviar email, atualizar CRM, etc
 * 
 * 3. WEBHOOK FALHADO
 *    POST falha
 *    ↓
 *    WebhookLog marcado como 'retrying'
 *    ↓ (Job: webhooks:retry)
 *    Retentar com backoff exponencial
 *    ↓
 *    Sucesso ou falha final após max_retries
 * 
 * 4. MÚLTIPLOS WEBHOOKS
 *    Um evento pode ir para N webhooks
 *    Cada um tem seu próprio log de entrega
 *    Independentes entre si
 */
