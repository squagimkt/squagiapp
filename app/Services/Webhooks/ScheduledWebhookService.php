<?php

namespace App\Services\Webhooks;

use App\Models\Webhook;
use App\Models\Invoice;
use App\Models\Estimate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Serviço para disparar webhooks agendados
 * - Faturas vencendo em 7 dias ou vencidas (diariamente às 10h)
 * - Orçamentos expirando em 3 dias ou expirados (diariamente às 10h)
 */
class ScheduledWebhookService
{
    protected WebhookDispatcher $dispatcher;

    public function __construct(WebhookDispatcher $dispatcher)
    {
        $this->dispatcher = $dispatcher;
    }

    /**
     * Enviar webhook de faturas vencendo
     * Executado diariamente às 10h
     */
    public function sendExpiringInvoices(): array
    {
        try {
            $webhook = Webhook::where('name', 'Sistema')->first();
            
            if (!$webhook || $webhook->status !== 'active') {
                return [
                    'success' => false,
                    'message' => 'Webhook não está ativo',
                    'invoices_count' => 0,
                ];
            }

            if (!$webhook->events || !in_array('invoices.expiring', $webhook->events)) {
                return [
                    'success' => false,
                    'message' => 'Webhook não está subscrito ao evento invoices.expiring',
                    'invoices_count' => 0,
                ];
            }

            // Buscar faturas que:
            // 1. Venceram até 7 dias atrás (passado)
            // 2. OU que vencerão nos próximos 7 dias (futuro)
            $sevenDaysAgo = Carbon::now()->subDays(7)->startOfDay();
            $sevenDaysLater = Carbon::now()->addDays(7)->endOfDay();

            $invoices = Invoice::whereBetween('due_date', [$sevenDaysAgo, $sevenDaysLater])
                ->where('status', '!=', 'paid')
                ->with('client')
                ->get();

            if ($invoices->isEmpty()) {
                Log::info('Nenhuma fatura vencendo para notificar');
                return [
                    'success' => true,
                    'message' => 'Nenhuma fatura vencendo',
                    'invoices_count' => 0,
                ];
            }

            // Construir payload com lista de faturas
            $payload = $this->buildExpiringInvoicesPayload($invoices);

            // Disparar evento
            $this->dispatcher->dispatch(
                'invoices.expiring',
                'Invoice',
                0, // ID agregado
                $payload
            );

            Log::info('Webhook de faturas vencendo enviado', [
                'webhook_id' => $webhook->id,
                'invoices_count' => $invoices->count(),
                'total_amount' => $invoices->sum('total'),
            ]);

            return [
                'success' => true,
                'message' => 'Webhook de faturas vencendo enviado com sucesso!',
                'invoices_count' => $invoices->count(),
                'total_amount' => (float) $invoices->sum('total'),
            ];
        } catch (\Exception $e) {
            Log::error('Erro ao enviar webhook de faturas vencendo', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Erro ao enviar webhook: ' . $e->getMessage(),
                'invoices_count' => 0,
            ];
        }
    }

    /**
     * Enviar webhook de orçamentos expirando
     * Executado diariamente às 10h
     */
    public function sendExpiringEstimates(): array
    {
        try {
            $webhook = Webhook::where('name', 'Sistema')->first();
            
            if (!$webhook || $webhook->status !== 'active') {
                return [
                    'success' => false,
                    'message' => 'Webhook não está ativo',
                    'estimates_count' => 0,
                ];
            }

            if (!$webhook->events || !in_array('estimates.expiring', $webhook->events)) {
                return [
                    'success' => false,
                    'message' => 'Webhook não está subscrito ao evento estimates.expiring',
                    'estimates_count' => 0,
                ];
            }

            // Buscar orçamentos que:
            // 1. Expiraram até 3 dias atrás (passado)
            // 2. OU que expiram nos próximos 3 dias (futuro)
            $threeDaysAgo = Carbon::now()->subDays(3)->startOfDay();
            $threeDaysLater = Carbon::now()->addDays(3)->endOfDay();

            $estimates = Estimate::whereBetween('expiration_date', [$threeDaysAgo, $threeDaysLater])
                ->whereIn('status', ['pending', 'sent'])
                ->with('client')
                ->get();

            if ($estimates->isEmpty()) {
                Log::info('Nenhum orçamento expirando para notificar');
                return [
                    'success' => true,
                    'message' => 'Nenhum orçamento expirando',
                    'estimates_count' => 0,
                ];
            }

            // Construir payload com lista de orçamentos
            $payload = $this->buildExpiringEstimatesPayload($estimates);

            // Disparar evento
            $this->dispatcher->dispatch(
                'estimates.expiring',
                'Estimate',
                0, // ID agregado
                $payload
            );

            Log::info('Webhook de orçamentos expirando enviado', [
                'webhook_id' => $webhook->id,
                'estimates_count' => $estimates->count(),
                'total_amount' => $estimates->sum('total'),
            ]);

            return [
                'success' => true,
                'message' => 'Webhook de orçamentos expirando enviado com sucesso!',
                'estimates_count' => $estimates->count(),
                'total_amount' => (float) $estimates->sum('total'),
            ];
        } catch (\Exception $e) {
            Log::error('Erro ao enviar webhook de orçamentos expirando', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Erro ao enviar webhook: ' . $e->getMessage(),
                'estimates_count' => 0,
            ];
        }
    }

    /**
     * Construir payload de faturas vencendo
     */
    protected function buildExpiringInvoicesPayload($invoices): array
    {
        $today = Carbon::now()->startOfDay();
        
        return [
            'invoices' => $invoices->map(function ($invoice) use ($today) {
                $daysUntilExpiry = $invoice->due_date->diffInDays($today);
                
                return [
                    'invoice_id' => $invoice->id,
                    'number' => $invoice->number,
                    'total' => (float) $invoice->total,
                    'due_date' => $invoice->due_date->format('Y-m-d'),
                    'days_until_expiry' => $daysUntilExpiry,
                    'is_expired' => $daysUntilExpiry > 0,
                    'client' => [
                        'id' => $invoice->client?->id,
                        'name' => $invoice->client?->name,
                        'email' => $invoice->client?->email,
                    ],
                    'invoice_url' => route('invoices.show', $invoice->id),
                ];
            })->toArray(),
            'total_count' => $invoices->count(),
            'total_amount' => (float) $invoices->sum('total'),
            'sent_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Construir payload de orçamentos expirando
     */
    protected function buildExpiringEstimatesPayload($estimates): array
    {
        $today = Carbon::now()->startOfDay();
        
        return [
            'estimates' => $estimates->map(function ($estimate) use ($today) {
                $daysUntilExpiry = $estimate->expiration_date->diffInDays($today);
                
                return [
                    'estimate_id' => $estimate->id,
                    'number' => $estimate->number,
                    'total' => (float) $estimate->total,
                    'expiration_date' => $estimate->expiration_date->format('Y-m-d'),
                    'days_until_expiry' => $daysUntilExpiry,
                    'is_expired' => $daysUntilExpiry > 0,
                    'client' => [
                        'id' => $estimate->client?->id,
                        'name' => $estimate->client?->name,
                        'email' => $estimate->client?->email,
                    ],
                    'estimate_url' => route('estimates.show', $estimate->id),
                ];
            })->toArray(),
            'total_count' => $estimates->count(),
            'total_amount' => (float) $estimates->sum('total'),
            'sent_at' => now()->toIso8601String(),
        ];
    }
}
