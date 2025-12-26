<?php

namespace App\Services\Webhooks;

use App\Models\Webhook;
use App\Models\WebhookLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebhookDispatcher
{
    /**
     * Disparar webhook para um evento
     */
    public function dispatch(string $eventKey, string $entityType, int $entityId, array $payload): void
    {
        // Buscar webhook "Sistema" (que é global e recebe todas as notificações)
        $webhooks = Webhook::active()
            ->where('name', 'Sistema')
            ->get();

        foreach ($webhooks as $webhook) {
            $this->sendWebhook($webhook, $eventKey, $entityType, $entityId, $payload);
        }
    }

    /**
     * Disparar webhook em lote para um evento (batch - todas as entidades em uma requisição)
     */
    public function dispatchBatch(string $eventKey, string $entityType, ?int $entityId, array $payload): void
    {
        // Buscar webhook "Sistema" (que é global e recebe todas as notificações)
        $webhooks = Webhook::active()
            ->where('name', 'Sistema')
            ->get();

        foreach ($webhooks as $webhook) {
            $this->sendWebhookBatch($webhook, $eventKey, $entityType, $entityId, $payload);
        }
    }

    /**
     * Enviar webhook para um destino específico
     */
    public function sendWebhook(Webhook $webhook, string $eventKey, string $entityType, int $entityId, array $payload): void
    {
        try {
            // Preparar payload com metadados
            $fullPayload = [
                'event' => $eventKey,
                'timestamp' => now()->toIso8601String(),
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'webhook_id' => $webhook->ulid,
                'data' => $payload,
            ];

            // Criar log do webhook
            $log = WebhookLog::create([
                'webhook_id' => $webhook->id,
                'event' => $eventKey,
                'event_type' => $eventKey,
                'payload' => $fullPayload,
                'status' => 'pending',
                'entity_type' => $entityType,
                'entity_id' => $entityId,
            ]);

            // Enviar o webhook
            $this->send($webhook, $fullPayload, $log);

        } catch (\Exception $e) {
            Log::error('Erro ao disparar webhook', [
                'webhook_id' => $webhook->id,
                'event' => $eventKey,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Enviar webhook em lote (batch) para um destino específico
     * Envia TODAS as entidades em uma ÚNICA requisição
     */
    public function sendWebhookBatch(Webhook $webhook, string $eventKey, string $entityType, ?int $entityId, array $payload): void
    {
        try {
            // Preparar payload com metadados para batch
            $fullPayload = [
                'event' => $eventKey,
                'timestamp' => now()->toIso8601String(),
                'entity_type' => $entityType,
                'entity_id' => $entityId, // null para batch
                'webhook_id' => $webhook->ulid,
                'batch' => true,
                'count' => $payload['count'] ?? 0,
                'data' => $payload,
            ];

            // Criar log do webhook
            $log = WebhookLog::create([
                'webhook_id' => $webhook->id,
                'event' => $eventKey,
                'event_type' => $eventKey,
                'payload' => $fullPayload,
                'status' => 'pending',
                'entity_type' => $entityType,
                'entity_id' => $entityId,
            ]);

            // Enviar o webhook
            $this->send($webhook, $fullPayload, $log);

        } catch (\Exception $e) {
            Log::error('Erro ao disparar webhook em lote', [
                'webhook_id' => $webhook->id,
                'event' => $eventKey,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Enviar requisição HTTP para o webhook
     */
    protected function send(Webhook $webhook, array $payload, WebhookLog $log): void
    {
        try {
            $headers = [
                'Content-Type' => 'application/json',
                'User-Agent' => 'Squagi-Webhooks/1.0',
                'X-Webhook-ID' => $webhook->ulid,
                'X-Delivery-ID' => $log->id,
            ];

            // Adicionar headers customizados
            if ($webhook->headers) {
                $headers = array_merge($headers, $webhook->headers);
            }

            $response = Http::withHeaders($headers)
                ->timeout(30)
                ->withoutVerifying() // Ignorar verificação de certificado SSL
                ->retry(0)
                ->post($webhook->url, $payload);

            if ($response->successful()) {
                $log->markAsDelivered($response->status(), $response->json());
            } else {
                $log->markAsFailed(
                    "HTTP {$response->status()}: " . $response->body(),
                    $response->status()
                );
            }

        } catch (\Exception $e) {
            $log->markAsFailed($e->getMessage());
            Log::error('Erro ao enviar webhook', [
                'webhook_id' => $webhook->id,
                'log_id' => $log->id,
                'error' => $e->getMessage(),
                'url' => $webhook->url,
            ]);
        }
    }

    /**
     * Retentar webhooks pendentes
     */
    public function retryPending(): int
    {
        $logs = WebhookLog::pending()
            ->whereNotNull('next_retry_at')
            ->where('next_retry_at', '<=', now())
            ->with('webhook')
            ->get();

        $count = 0;
        foreach ($logs as $log) {
            if ($log->webhook && $log->webhook->status === 'active') {
                $payload = $log->payload;
                $log->retry();
                $this->send($log->webhook, $payload, $log);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Construir payload de uma Fatura
     */
    public static function buildInvoicePayload($invoice, $event = 'single'): array
    {
        // Get company users (colaboradores e proprietários)
        $companyUsers = [];
        if ($invoice->company) {
            $companyUsers = $invoice->company->users()->with('user')->get()->map(fn($cu) => [
                'id' => $cu->user->id,
                'name' => $cu->user->name,
                'email' => $cu->user->email,
                'phone' => $cu->user->phone,
                'role' => $cu->role, // proprietario ou colaborador
                'notification_preferences' => [
                    'push' => (bool) $cu->user->notify_push,
                    'sms' => (bool) $cu->user->notify_sms,
                    'whatsapp' => (bool) $cu->user->notify_whatsapp,
                    'email' => (bool) $cu->user->notify_email,
                ],
            ])->toArray();
        }

        return [
            'id' => $invoice->id,
            'entity_type' => 'invoice',
            'event' => $event,
            'status' => $invoice->status,
            'amount' => $invoice->total,
            'issued_date' => $invoice->date ? $invoice->date->format('Y-m-d') : now()->format('Y-m-d'),
            'due_date' => $invoice->duedate ? $invoice->duedate->format('Y-m-d') : now()->addDays(30)->format('Y-m-d'),
            'created_at' => $invoice->created_at ? $invoice->created_at->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
            'url' => url("/invoices/{$invoice->hash}"),
            'company' => [
                'id' => $invoice->company?->id,
                'name' => $invoice->company?->name,
                'email' => $invoice->company?->email,
                'phone' => $invoice->company?->phone,
                'users' => $companyUsers, // Lista de usuários (colaboradores e proprietários)
            ],
            'items' => $invoice->items->map(fn($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'description' => $item->description,
                'unit' => $item->unit,
                'value' => $item->value,
            ]),
            'payments' => $invoice->payments->map(fn($payment) => [
                'id' => $payment->id,
                'amount' => $payment->amount,
                'paid_at' => $payment->paid_at,
                'payment_method' => $payment->payment_method,
            ]),
        ];
    }

    /**
     * Construir payload de um Orçamento
     */
    public static function buildEstimatePayload($estimate, $event = 'single'): array
    {
        // Get company users (colaboradores e proprietários)
        $companyUsers = [];
        if ($estimate->company) {
            $companyUsers = $estimate->company->users()->with('user')->get()->map(fn($cu) => [
                'id' => $cu->user->id,
                'name' => $cu->user->name,
                'email' => $cu->user->email,
                'phone' => $cu->user->phone,
                'role' => $cu->role, // proprietario ou colaborador
                'notification_preferences' => [
                    'push' => (bool) $cu->user->notify_push,
                    'sms' => (bool) $cu->user->notify_sms,
                    'whatsapp' => (bool) $cu->user->notify_whatsapp,
                    'email' => (bool) $cu->user->notify_email,
                ],
            ])->toArray();
        }

        return [
            'id' => $estimate->id,
            'entity_type' => 'estimate',
            'event' => $event,
            'status' => $estimate->status,
            'amount' => $estimate->total,
            'issued_date' => $estimate->date ? $estimate->date->format('Y-m-d') : now()->format('Y-m-d'),
            'due_date' => $estimate->duedate ? $estimate->duedate->format('Y-m-d') : now()->addDays(30)->format('Y-m-d'),
            'created_at' => $estimate->created_at ? $estimate->created_at->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
            'url' => url("/estimates/{$estimate->hash}"),
            'company' => [
                'id' => $estimate->company?->id,
                'name' => $estimate->company?->name,
                'email' => $estimate->company?->email,
                'phone' => $estimate->company?->phone,
                'users' => $companyUsers, // Lista de usuários (colaboradores e proprietários)
            ],
            'lead' => [
                'id' => $estimate->lead?->id,
                'name' => $estimate->lead?->name,
                'email' => $estimate->lead?->email,
                'phone' => $estimate->lead?->phone,
            ],
            'items' => $estimate->estimateItems->map(fn($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'description' => $item->description,
                'unit' => $item->unit,
                'value' => $item->value,
            ]),
        ];
    }

    /**
     * Construir payload de um Pagamento
     */
    public static function buildPaymentPayload($payment): array
    {
        $payable = $payment->payable;
        
        return [
            'id' => $payment->id,
            'amount' => $payment->amount,
            'status' => $payment->status,
            'paid_at' => $payment->paid_at,
            'payment_method' => $payment->payment_method,
            'payable_type' => class_basename($payable),
            'payable_id' => $payable->id,
            'related_data' => match (class_basename($payable)) {
                'Invoice' => self::buildInvoicePayload($payable),
                'Estimate' => self::buildEstimatePayload($payable),
                default => [],
            },
        ];
    }

    /**
     * Construir payload de Fatura Vencendo
     */
    public static function buildInvoiceExpiringPayload($invoice, $daysUntilExpiry, $event = 'single'): array
    {
        return self::buildInvoicePayload($invoice, $event);
    }

    /**
     * Construir payload de Orçamento Vencendo
     */
    public static function buildEstimateExpiringPayload($estimate, $daysUntilExpiry, $event = 'single'): array
    {
        return self::buildEstimatePayload($estimate, $event);
    }

    /**
     * Mensagem de vencimento de fatura
     */
    private static function getInvoiceExpiryMessage($daysUntilExpiry): string
    {
        if ($daysUntilExpiry < 0) {
            $daysOverdue = abs($daysUntilExpiry);
            return "Fatura vencida há " . $daysOverdue . " dia(s)";
        } elseif ($daysUntilExpiry === 0) {
            return "Fatura vence hoje";
        } else {
            return "Fatura vence em " . $daysUntilExpiry . " dia(s)";
        }
    }

    /**
     * Mensagem de vencimento de orçamento
     */
    private static function getEstimateExpiryMessage($daysUntilExpiry): string
    {
        if ($daysUntilExpiry < 0) {
            $daysOverdue = abs($daysUntilExpiry);
            return "Orçamento expirou há " . $daysOverdue . " dia(s)";
        } elseif ($daysUntilExpiry === 0) {
            return "Orçamento expira hoje";
        } else {
            return "Orçamento expira em " . $daysUntilExpiry . " dia(s)";
        }
    }

    /**
     * Construir payload de um Pagamento de Fatura
     * Inclui os dados da fatura vinculada, empresa e usuários
     */
    public static function buildInvoicePaymentPayload($invoicePayment, $invoice, $event = 'single'): array
    {
        // Get company users (colaboradores e proprietários)
        $companyUsers = [];
        if ($invoice->company) {
            $companyUsers = $invoice->company->users()->with('user')->get()->map(fn($cu) => [
                'id' => $cu->user->id,
                'name' => $cu->user->name,
                'email' => $cu->user->email,
                'phone' => $cu->user->phone,
                'role' => $cu->role, // proprietario ou colaborador
                'notification_preferences' => [
                    'push' => (bool) $cu->user->notify_push,
                    'sms' => (bool) $cu->user->notify_sms,
                    'whatsapp' => (bool) $cu->user->notify_whatsapp,
                    'email' => (bool) $cu->user->notify_email,
                ],
            ])->toArray();
        }

        return [
            // Dados da Fatura
            'invoice' => [
                'id' => $invoice->id,
                'entity_type' => 'invoice',
                'event' => $event,
                'status' => $invoice->status,
                'amount' => (float) $invoice->total,
                'issued_date' => $invoice->date ? $invoice->date->format('Y-m-d') : now()->format('Y-m-d'),
                'due_date' => $invoice->duedate ? $invoice->duedate->format('Y-m-d') : now()->addDays(30)->format('Y-m-d'),
                'created_at' => $invoice->created_at ? $invoice->created_at->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
                'url' => url("/invoices/{$invoice->hash}"),
                'company' => [
                    'id' => $invoice->company?->id,
                    'name' => $invoice->company?->name,
                    'email' => $invoice->company?->email,
                    'phone' => $invoice->company?->phone,
                    'users' => $companyUsers,
                ],
                'items' => $invoice->items->map(fn($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'description' => $item->description,
                    'unit' => $item->unit,
                    'value' => $item->value,
                ])->toArray(),
                'payments' => $invoice->payments->map(fn($payment) => [
                    'id' => $payment->id,
                    'amount' => (float) $payment->value,
                    'date' => $payment->date ? $payment->date->format('Y-m-d H:i:s') : null,
                    'recorded_date' => $payment->daterecorded ? $payment->daterecorded->format('Y-m-d H:i:s') : null,
                    'payment_mode' => $payment->paymentmode,
                    'payment_method' => $payment->paymentmethod,
                    'transaction_id' => $payment->transactionid,
                    'note' => $payment->note,
                ])->toArray(),
            ],
            // Dados do Pagamento
            'payment' => [
                'id' => $invoicePayment->id,
                'entity_type' => 'payment',
                'invoice_id' => $invoicePayment->invoice_id,
                'amount' => (float) $invoicePayment->value,
                'payment_mode' => $invoicePayment->paymentmode,
                'payment_method' => $invoicePayment->paymentmethod,
                'date' => $invoicePayment->date ? $invoicePayment->date->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
                'recorded_date' => $invoicePayment->daterecorded ? $invoicePayment->daterecorded->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
                'transaction_id' => $invoicePayment->transactionid,
                'note' => $invoicePayment->note,
                'url' => url("/receipts/{$invoicePayment->id}"),
                'payer_company' => [
                    'id' => $invoicePayment->payerCompany?->id,
                    'name' => $invoicePayment->payerCompany?->name,
                    'email' => $invoicePayment->payerCompany?->email,
                    'phone' => $invoicePayment->payerCompany?->phone,
                ],
                'payer_user' => [
                    'id' => $invoicePayment->payerUser?->id,
                    'name' => $invoicePayment->payerUser?->name,
                    'email' => $invoicePayment->payerUser?->email,
                    'phone' => $invoicePayment->payerUser?->phone,
                ],
                'created_at' => $invoicePayment->created_at ? $invoicePayment->created_at->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
            ],
        ];
    }
}
