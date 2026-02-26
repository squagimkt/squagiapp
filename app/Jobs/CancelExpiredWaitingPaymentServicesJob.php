<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Service;
use Illuminate\Support\Facades\Log;

class CancelExpiredWaitingPaymentServicesJob implements ShouldQueue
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
     * Procura por serviços em status 'waiting_payment' criados há mais de 24 horas
     * SEM nenhuma fatura vinculada e os cancela automaticamente.
     */
    public function handle(): void
    {
        try {
            // Busca serviços que:
            // 1. Estão em waiting_payment
            // 2. Foram criados há mais de 24 horas
            // 3. NÃO têm fatura vinculada
            $expiredServices = Service::where('status', 'waiting_payment')
                ->whereNull('invoice_id')
                ->where('created_at', '<', now()->subHours(24))
                ->get();

            if ($expiredServices->isEmpty()) {
                Log::info('CancelExpiredWaitingPaymentServicesJob: Nenhum serviço expirado encontrado');
                return;
            }

            // Cancela cada serviço
            foreach ($expiredServices as $service) {
                try {
                    $service->update([
                        'status' => 'canceled',
                    ]);

                    Log::info(
                        'CancelExpiredWaitingPaymentServicesJob: Serviço cancelado',
                        [
                            'service_id' => $service->id,
                            'reason' => 'aguardando_pagamento_24h_sem_fatura',
                            'created_at' => $service->created_at,
                        ]
                    );
                } catch (\Exception $e) {
                    Log::error(
                        'CancelExpiredWaitingPaymentServicesJob: Erro ao cancelar serviço',
                        [
                            'service_id' => $service->id,
                            'error' => $e->getMessage(),
                        ]
                    );
                }
            }

            Log::info(
                'CancelExpiredWaitingPaymentServicesJob: Processamento concluído',
                [
                    'total_cancelados' => $expiredServices->count(),
                ]
            );
        } catch (\Exception $e) {
            Log::error(
                'CancelExpiredWaitingPaymentServicesJob: Erro crítico',
                [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]
            );
        }
    }
}
