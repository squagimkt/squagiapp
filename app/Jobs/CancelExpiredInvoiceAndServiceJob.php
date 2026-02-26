<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Invoice;
use App\Models\Service;
use App\Enums\StatusEnum;
use Illuminate\Support\Facades\Log;

class CancelExpiredInvoiceAndServiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        // Job não precisa de parâmetros
    }

    /**
     * Execute the job.
     * 
     * Procura por faturas 50/50 primeira que venceram e:
     * 1. Cancela o serviço vinculado (se houver)
     * 2. Marca a fatura como vencida/cancelada
     */
    public function handle(): void
    {
        try {
            // Busca faturas que:
            // 1. Tipo = 50/50
            // 2. É a primeira (parent_invoice_id IS NULL)
            // 3. Vencimento < hoje
            // 4. Status != 'paid' (não está paga)
            $expiredInvoices = Invoice::where('type', '50/50')
                ->whereNull('parent_invoice_id')
                ->where('duedate', '<', now()->toDateString())
                ->whereNotIn('status', [StatusEnum::INVOICE_PAID, StatusEnum::INVOICE_CANCELED, 'paid', 'canceled'])
                ->with('service')
                ->get();

            if ($expiredInvoices->isEmpty()) {
                Log::info('CancelExpiredInvoiceAndServiceJob: Nenhuma fatura expirada encontrada');
                return;
            }

            // Processa cada fatura
            foreach ($expiredInvoices as $invoice) {
                try {
                    // Se tem serviço vinculado
                    if ($invoice->service_id && $invoice->service) {
                        $service = $invoice->service;

                        // Cancela o serviço
                        $service->update([
                            'status' => 'canceled',
                            'invoice_id' => null,
                        ]);

                        Log::info(
                            'CancelExpiredInvoiceAndServiceJob: Serviço cancelado',
                            [
                                'invoice_id' => $invoice->id,
                                'service_id' => $service->id,
                                'reason' => 'fatura_50_50_vencida',
                                'invoice_duedate' => $invoice->duedate,
                            ]
                        );
                    }

                    // Marca fatura como cancelada/expirada
                    $invoiceStatus = 'canceled'; // ou 'expired' se preferir

                    $invoice->update([
                        'status' => $invoiceStatus,
                    ]);

                    Log::info(
                        'CancelExpiredInvoiceAndServiceJob: Fatura cancelada',
                        [
                            'invoice_id' => $invoice->id,
                            'old_status' => 'pending',
                            'new_status' => $invoiceStatus,
                            'duedate' => $invoice->duedate,
                        ]
                    );
                } catch (\Exception $e) {
                    Log::error(
                        'CancelExpiredInvoiceAndServiceJob: Erro ao processar fatura',
                        [
                            'invoice_id' => $invoice->id,
                            'error' => $e->getMessage(),
                        ]
                    );
                }
            }

            Log::info(
                'CancelExpiredInvoiceAndServiceJob: Processamento concluído',
                [
                    'total_processadas' => $expiredInvoices->count(),
                ]
            );
        } catch (\Exception $e) {
            Log::error(
                'CancelExpiredInvoiceAndServiceJob: Erro crítico',
                [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]
            );
        }
    }
}
