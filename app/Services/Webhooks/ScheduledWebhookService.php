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
     * Envia TODAS as faturas em uma ÚNICA requisição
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

            // Webhook global não precisa de verificação de evento

            // Buscar faturas que:
            // 1. JÁ VENCERAM (não importa há quanto tempo)
            // 2. OU que vencerão nos próximos 7 dias
            $sevenDaysLater = Carbon::now()->addDays(7)->endOfDay();

            $invoices = Invoice::where('duedate', '<=', $sevenDaysLater)
                ->where('status', '=', 'pending')
                ->get();

            if ($invoices->isEmpty()) {
                Log::info('Nenhuma fatura vencendo para notificar');
                return [
                    'success' => true,
                    'message' => 'Nenhuma fatura vencendo',
                    'invoices_count' => 0,
                ];
            }

            // Construir payload ÚNICO com TODAS as faturas
            $payload = $this->buildBatchExpiringInvoicesPayload($invoices);
            
            // Disparar evento único com todas as faturas
            $this->dispatcher->dispatchBatch(
                'reminder',
                'invoice',
                null, // Sem ID específico
                $payload
            );

            Log::info('Webhook de faturas vencendo enviado (batch)', [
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
     * Envia TODOS os orçamentos em uma ÚNICA requisição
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

            // Webhook global não precisa de verificação de evento

            // Buscar orçamentos que:
            // 1. EXPIRAM HOJE
            // 2. OU que expirarão nos próximos 7 dias
            // Status: pending (pendente) ou accepted (aceito)
            $today = Carbon::now()->startOfDay();
            $sevenDaysLater = Carbon::now()->addDays(7)->endOfDay();

            $estimates = Estimate::whereBetween('duedate', [$today, $sevenDaysLater])
                ->whereIn('status', ['pending', 'accepted'])
                ->get();

            if ($estimates->isEmpty()) {
                Log::info('Nenhum orçamento expirando para notificar');
                return [
                    'success' => true,
                    'message' => 'Nenhum orçamento expirando',
                    'estimates_count' => 0,
                ];
            }

            // Construir payload ÚNICO com TODOS os orçamentos
            $payload = $this->buildBatchExpiringEstimatesPayload($estimates);
            
            // Disparar evento único com todos os orçamentos
            $this->dispatcher->dispatchBatch(
                'reminder',
                'estimate',
                null, // Sem ID específico
                $payload
            );

            Log::info('Webhook de orçamentos expirando enviado (batch)', [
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
     * Construir payload de uma Fatura
     */
    protected function buildExpiringInvoicesPayload($invoices): array
    {
        $today = Carbon::now()->startOfDay();
        
        return $invoices->map(function ($invoice) use ($today) {
            $daysUntilExpiry = $invoice->duedate->diffInDays($today);
            
            // Usar WebhookDispatcher para construir payload completo com todos os dados
            return WebhookDispatcher::buildInvoiceExpiringPayload($invoice, $daysUntilExpiry);
        })->toArray();
    }

    /**
     * Construir payload de um Orçamento
     */
    protected function buildExpiringEstimatesPayload($estimates): array
    {
        $today = Carbon::now()->startOfDay();
        
        return $estimates->map(function ($estimate) use ($today) {
            $daysUntilExpiry = $estimate->duedate->diffInDays($today);
            
            // Usar WebhookDispatcher para construir payload completo com todos os dados
            return WebhookDispatcher::buildEstimateExpiringPayload($estimate, $daysUntilExpiry);
        })->toArray();
    }

    /**
     * Construir payload BATCH de múltiplas faturas vencendo
     * Retorna um ARRAY na raiz, cada item contém uma fatura completa com todos os dados
     * Formato: [ { invoice: {...}, event: "reminder", entity_type: "invoice" }, ... ]
     */
    protected function buildBatchExpiringInvoicesPayload($invoices): array
    {
        $today = Carbon::now()->startOfDay();
        
        return $invoices->map(function ($invoice) use ($today) {
            $daysUntilExpiry = $invoice->duedate->diffInDays($today);
            $invoiceData = WebhookDispatcher::buildInvoiceExpiringPayload($invoice, $daysUntilExpiry, 'reminder');
            
            return [
                'invoice' => $invoiceData,
                'event' => 'reminder',
                'entity_type' => 'invoice',
            ];
        })->toArray();
    }

    /**
     * Construir payload BATCH de múltiplos orçamentos expirando
     * Retorna um ARRAY na raiz, cada item contém um orçamento completo com todos os dados
     * Formato: [ { estimate: {...}, event: "reminder", entity_type: "estimate" }, ... ]
     */
    protected function buildBatchExpiringEstimatesPayload($estimates): array
    {
        $today = Carbon::now()->startOfDay();
        
        return $estimates->map(function ($estimate) use ($today) {
            $daysUntilExpiry = $estimate->duedate->diffInDays($today);
            $estimateData = WebhookDispatcher::buildEstimateExpiringPayload($estimate, $daysUntilExpiry, 'reminder');
            
            return [
                'estimate' => $estimateData,
                'event' => 'reminder',
                'entity_type' => 'estimate',
            ];
        })->toArray();
    }
}
