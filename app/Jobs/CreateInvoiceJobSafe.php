<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Services\SafeInvoiceCreationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Job para criar invoice de forma segura em fila
 * 
 * Benefícios:
 * - Processa de forma assíncrona
 * - Retentativas automáticas
 * - Idempotente (não cria duplicatas)
 * - Escala para múltiplas workers
 */
class CreateInvoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Número máximo de tentativas
     */
    public int $tries = 3;

    /**
     * Tempo em segundos antes de retentar
     */
    public int $backoff = 60;

    /**
     * Dados da invoice
     */
    private array $data;

    /**
     * Chave de idempotência
     */
    private string $idempotencyKey;

    /**
     * Create a new job instance.
     */
    public function __construct(array $data, string $idempotencyKey)
    {
        $this->data = $data;
        $this->idempotencyKey = $idempotencyKey;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('CreateInvoiceJob - Iniciando processamento', [
            'idempotency_key' => $this->idempotencyKey,
            'job_id' => $this->job->getJobId(),
            'attempt' => $this->attempts(),
        ]);

        $service = new SafeInvoiceCreationService();
        $result = $service->createInvoiceSafely($this->data, $this->idempotencyKey);

        if (!$result['success']) {
            Log::error('CreateInvoiceJob - Falha na criação', [
                'idempotency_key' => $this->idempotencyKey,
                'error' => $result['error'],
                'attempt' => $this->attempts(),
            ]);

            // Retenta automaticamente (até $tries vezes)
            if ($this->attempts() < $this->tries) {
                $this->release($this->backoff);
                return;
            }

            // Se falhou todas as tentativas, loga erro crítico
            Log::critical('CreateInvoiceJob - Falha permanente', [
                'idempotency_key' => $this->idempotencyKey,
                'error' => $result['error'],
            ]);

            throw new \Exception("Falha ao criar invoice: {$result['error']}");
        }

        Log::info('CreateInvoiceJob - Sucesso', [
            'idempotency_key' => $this->idempotencyKey,
            'invoice_id' => $result['invoice']->id,
            'is_duplicate' => $result['is_duplicate'],
        ]);
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('CreateInvoiceJob - Job falhou permanentemente', [
            'idempotency_key' => $this->idempotencyKey,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]);
    }
}
