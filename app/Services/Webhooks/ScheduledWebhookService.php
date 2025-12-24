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
            // 1. JÁ VENCERAM (não importa há quanto tempo)
            // 2. OU que vencerão nos próximos 7 dias
            $sevenDaysLater = Carbon::now()->addDays(7)->endOfDay();

            $invoices = Invoice::where('due_date', '<=', $sevenDaysLater)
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

            // Enviar um webhook por fatura
            $payloads = $this->buildExpiringInvoicesPayload($invoices);
            
            foreach ($invoices as $index => $invoice) {
                $payload = $payloads[$index];
                
                // Disparar evento individual para cada fatura
                $this->dispatcher->dispatch(
                    'invoices.expiring',
                    'Invoice',
                    $invoice->id,
                    $payload
                );
            }

            Log::info('Webhooks de faturas vencendo enviados', [
                'webhook_id' => $webhook->id,
                'invoices_count' => $invoices->count(),
                'total_amount' => $invoices->sum('total'),
            ]);

            return [
                'success' => true,
                'message' => 'Webhooks de faturas vencendo enviados com sucesso!',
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
            // 1. EXPIRAM HOJE
            // 2. OU que expiram nos próximos 7 dias (futuro apenas)
            $today = Carbon::now()->startOfDay();
            $sevenDaysLater = Carbon::now()->addDays(7)->endOfDay();

            $estimates = Estimate::whereBetween('expiration_date', [$today, $sevenDaysLater])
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

            // Enviar um webhook por orçamento
            $payloads = $this->buildExpiringEstimatesPayload($estimates);
            
            foreach ($estimates as $index => $estimate) {
                $payload = $payloads[$index];
                
                // Disparar evento individual para cada orçamento
                $this->dispatcher->dispatch(
                    'estimates.expiring',
                    'Estimate',
                    $estimate->id,
                    $payload
                );
            }

            Log::info('Webhooks de orçamentos expirando enviados', [
                'webhook_id' => $webhook->id,
                'estimates_count' => $estimates->count(),
                'total_amount' => $estimates->sum('total'),
            ]);

            return [
                'success' => true,
                'message' => 'Webhooks de orçamentos expirando enviados com sucesso!',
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
     * Retorna array com um payload completo para cada fatura
     */
    protected function buildExpiringInvoicesPayload($invoices): array
    {
        $today = Carbon::now()->startOfDay();
        
        return $invoices->map(function ($invoice) use ($today) {
            $daysUntilExpiry = $invoice->due_date->diffInDays($today);
            
            // Usar WebhookDispatcher para construir payload completo com todos os dados
            return WebhookDispatcher::buildInvoiceExpiringPayload($invoice, $daysUntilExpiry);
        })->toArray();
    }

    /**
     * Construir payload de orçamentos expirando
     * Retorna array com um payload completo para cada orçamento
     */
    protected function buildExpiringEstimatesPayload($estimates): array
    {
        $today = Carbon::now()->startOfDay();
        
        return $estimates->map(function ($estimate) use ($today) {
            $daysUntilExpiry = $estimate->expiration_date->diffInDays($today);
            
            // Usar WebhookDispatcher para construir payload completo com todos os dados
            return WebhookDispatcher::buildEstimateExpiringPayload($estimate, $daysUntilExpiry);
        })->toArray();
    }
}
