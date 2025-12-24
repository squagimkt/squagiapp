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
        // Buscar webhooks inscritos neste evento
        $webhooks = Webhook::forEvent($eventKey)->get();

        foreach ($webhooks as $webhook) {
            $this->sendWebhook($webhook, $eventKey, $entityType, $entityId, $payload);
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
    public static function buildInvoicePayload($invoice): array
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
            'number' => $invoice->number,
            'status' => $invoice->status,
            'amount' => $invoice->total,
            'issued_date' => $invoice->date ? $invoice->date->format('Y-m-d') : now()->format('Y-m-d'),
            'due_date' => $invoice->duedate ? $invoice->duedate->format('Y-m-d') : now()->addDays(30)->format('Y-m-d'),
            'created_at' => $invoice->created_at ? $invoice->created_at->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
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
    public static function buildEstimatePayload($estimate): array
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
            'number' => $estimate->number,
            'status' => $estimate->status,
            'amount' => $estimate->total,
            'issued_date' => $estimate->date ? $estimate->date->format('Y-m-d') : now()->format('Y-m-d'),
            'due_date' => $estimate->duedate ? $estimate->duedate->format('Y-m-d') : now()->addDays(30)->format('Y-m-d'),
            'created_at' => $estimate->created_at ? $estimate->created_at->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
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
    public static function buildInvoiceExpiringPayload($invoice, $daysUntilExpiry): array
    {
        $basePayload = self::buildInvoicePayload($invoice);
        
        return array_merge($basePayload, [
            'expiring_alert' => [
                'days_until_expiry' => $daysUntilExpiry,
                'status_label' => $daysUntilExpiry === 0 ? 'vencida_hoje' : ($daysUntilExpiry < 0 ? 'vencida' : 'vencendo_em_dias'),
                'message' => self::getInvoiceExpiryMessage($daysUntilExpiry),
            ],
        ]);
    }

    /**
     * Construir payload de Orçamento Vencendo
     */
    public static function buildEstimateExpiringPayload($estimate, $daysUntilExpiry): array
    {
        $basePayload = self::buildEstimatePayload($estimate);
        
        return array_merge($basePayload, [
            'expiring_alert' => [
                'days_until_expiry' => $daysUntilExpiry,
                'status_label' => $daysUntilExpiry === 0 ? 'vencida_hoje' : ($daysUntilExpiry < 0 ? 'vencida' : 'vencendo_em_dias'),
                'message' => self::getEstimateExpiryMessage($daysUntilExpiry),
            ],
        ]);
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
}
