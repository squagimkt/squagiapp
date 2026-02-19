<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Services\SafeInvoiceCreationService;
use Illuminate\Support\Facades\Log;

/**
 * Job para criar invoice de forma segura de forma síncrona
 * 
 * Benefícios:
 * - Executa imediatamente
 * - Idempotente (não cria duplicatas)
 * - Logging completo
 */
class CreateInvoiceJobSafe
{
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
        try {
            Log::info('CreateInvoiceJobSafe - Iniciando criação', [
                'idempotency_key' => $this->idempotencyKey,
            ]);

            $service = new SafeInvoiceCreationService();
            $result = $service->createInvoiceSafely($this->data, $this->idempotencyKey);

            if (!$result['success']) {
                Log::error('CreateInvoiceJobSafe - Falha na criação', [
                    'idempotency_key' => $this->idempotencyKey,
                    'error' => $result['error'],
                ]);

                throw new \Exception("Falha ao criar invoice: {$result['error']}");
            }

            Log::info('CreateInvoiceJobSafe - Sucesso', [
                'idempotency_key' => $this->idempotencyKey,
                'invoice_id' => $result['invoice']->id,
                'is_duplicate' => $result['is_duplicate'],
            ]);
        } catch (\Throwable $exception) {
            Log::error('CreateInvoiceJobSafe - Erro na execução', [
                'idempotency_key' => $this->idempotencyKey,
                'error' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]);
            throw $exception;
        }
    }
}
