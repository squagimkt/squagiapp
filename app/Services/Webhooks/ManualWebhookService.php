<?php

namespace App\Services\Webhooks;

use App\Models\Webhook;
use App\Models\Invoice;
use App\Models\Estimate;
use Illuminate\Support\Facades\Log;

/**
 * Serviço para enviar webhooks manualmente
 * Permite enviar faturas e orçamentos manualmente ao cliente
 */
class ManualWebhookService
{
    protected WebhookDispatcher $dispatcher;

    public function __construct(WebhookDispatcher $dispatcher)
    {
        $this->dispatcher = $dispatcher;
    }

    /**
     * Enviar fatura manualmente para cliente
     */
    public function sendInvoice(Invoice $invoice, ?string $recipientEmail = null): array
    {
        try {
            $webhook = Webhook::where('name', 'Sistema')->first();
            
            if (!$webhook || $webhook->status !== 'active') {
                return [
                    'success' => false,
                    'message' => 'Webhook não está ativo',
                ];
            }

            if (!$webhook->events || !in_array('invoice.sent_manual', $webhook->events)) {
                return [
                    'success' => false,
                    'message' => 'Webhook não está subscrito ao evento invoice.sent_manual',
                ];
            }

            // Preparar payload da fatura
            $payload = $this->buildInvoicePayload($invoice, $recipientEmail);

            // Disparar evento
            $this->dispatcher->dispatch(
                'invoice.sent_manual',
                'Invoice',
                $invoice->id,
                $payload
            );

            Log::info('Fatura enviada manualmente', [
                'invoice_id' => $invoice->id,
                'webhook_id' => $webhook->id,
            ]);

            return [
                'success' => true,
                'message' => 'Fatura enviada com sucesso!',
            ];
        } catch (\Exception $e) {
            Log::error('Erro ao enviar fatura manualmente', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Erro ao enviar fatura: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Enviar orçamento manualmente para cliente
     */
    public function sendEstimate(Estimate $estimate, ?string $recipientEmail = null): array
    {
        try {
            $webhook = Webhook::where('name', 'Sistema')->first();
            
            if (!$webhook || $webhook->status !== 'active') {
                return [
                    'success' => false,
                    'message' => 'Webhook não está ativo',
                ];
            }

            if (!$webhook->events || !in_array('estimate.sent_manual', $webhook->events)) {
                return [
                    'success' => false,
                    'message' => 'Webhook não está subscrito ao evento estimate.sent_manual',
                ];
            }

            // Preparar payload do orçamento
            $payload = $this->buildEstimatePayload($estimate, $recipientEmail);

            // Disparar evento
            $this->dispatcher->dispatch(
                'estimate.sent_manual',
                'Estimate',
                $estimate->id,
                $payload
            );

            Log::info('Orçamento enviado manualmente', [
                'estimate_id' => $estimate->id,
                'webhook_id' => $webhook->id,
            ]);

            return [
                'success' => true,
                'message' => 'Orçamento enviado com sucesso!',
            ];
        } catch (\Exception $e) {
            Log::error('Erro ao enviar orçamento manualmente', [
                'estimate_id' => $estimate->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Erro ao enviar orçamento: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Construir payload da fatura
     */
    protected function buildInvoicePayload(Invoice $invoice, ?string $recipientEmail = null): array
    {
        $client = $invoice->client;

        return [
            'invoice_id' => $invoice->id,
            'number' => $invoice->number,
            'total' => (float) $invoice->total,
            'due_date' => $invoice->due_date?->format('Y-m-d'),
            'status' => $invoice->status,
            'recipient_email' => $recipientEmail ?? $client?->email,
            'sent_at' => now()->toIso8601String(),
            'sent_by_user' => auth()->user()?->email ?? 'system',
            'client' => $client ? [
                'id' => $client->id,
                'name' => $client->name,
                'email' => $client->email,
                'phone' => $client->phone,
            ] : null,
            'items_count' => $invoice->items()->count(),
            'attachments' => [
                'invoice_url' => route('invoices.show', $invoice->id),
                'pdf_url' => route('invoices.pdf', $invoice->id),
            ],
        ];
    }

    /**
     * Construir payload do orçamento
     */
    protected function buildEstimatePayload(Estimate $estimate, ?string $recipientEmail = null): array
    {
        $client = $estimate->client;

        return [
            'estimate_id' => $estimate->id,
            'number' => $estimate->number,
            'total' => (float) $estimate->total,
            'expiration_date' => $estimate->expiration_date?->format('Y-m-d'),
            'status' => $estimate->status,
            'recipient_email' => $recipientEmail ?? $client?->email,
            'sent_at' => now()->toIso8601String(),
            'sent_by_user' => auth()->user()?->email ?? 'system',
            'client' => $client ? [
                'id' => $client->id,
                'name' => $client->name,
                'email' => $client->email,
                'phone' => $client->phone,
            ] : null,
            'items_count' => $estimate->items()->count(),
            'attachments' => [
                'estimate_url' => route('estimates.show', $estimate->id),
                'pdf_url' => route('estimates.pdf', $estimate->id),
            ],
        ];
    }
}
