<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateInvoiceRequest;
use App\Jobs\CreateInvoiceJobSafe;
use App\Models\Invoice;
use App\Services\SafeInvoiceCreationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

/**
 * Controller para criação segura de invoices
 * 
 * Features:
 * - Deduplicação via idempotency_key
 * - Suporte para fila (processamento async)
 * - Handling de race conditions
 */
class SafeInvoiceController extends Controller
{
    /**
     * Cria uma invoice de forma síncrona e segura
     * 
     * Ideal para:
     * - Operações que precisam de resposta imediata
     * - Fluxos de criação rápidos
     * - Debugging e testes
     */
    public function storeSync(CreateInvoiceRequest $request)
    {
        Log::info('SafeInvoiceController@storeSync - Iniciando', [
            'idempotency_key' => $request->getIdempotencyKey(),
            'user_id' => auth()->id(),
        ]);

        $service = new SafeInvoiceCreationService();
        $result = $service->createInvoiceSafely(
            $request->validated(),
            $request->getIdempotencyKey()
        );

        if (!$result['success']) {
            Log::warning('SafeInvoiceController@storeSync - Falha', [
                'idempotency_key' => $request->getIdempotencyKey(),
                'error' => $result['error'],
            ]);

            return response()->json([
                'success' => false,
                'error' => $result['error'],
                'message' => 'Erro ao criar fatura',
            ], 500);
        }

        Log::info('SafeInvoiceController@storeSync - Sucesso', [
            'idempotency_key' => $request->getIdempotencyKey(),
            'invoice_id' => $result['invoice']->id,
            'is_duplicate' => $result['is_duplicate'],
        ]);

        return response()->json([
            'success' => true,
            'message' => $result['is_duplicate'] 
                ? 'Fatura já foi criada anteriormente' 
                : 'Fatura criada com sucesso',
            'id' => $result['invoice']->id,
            'idempotency_key' => $request->getIdempotencyKey(),
            'is_duplicate' => $result['is_duplicate'],
            'redirect' => route('admin.invoices.index'),
        ], 201);
    }

    /**
     * Cria uma invoice de forma síncrona e segura via job
     * 
     * Executa de forma síncrona (sem fila):
     * - Idempotência via chave
     * - Retry logic interno
     * - Logging completo
     * 
     * Retorna:
     * - id da fatura criada
     * - is_duplicate se foi duplicada
     */
    public function storeAsync(CreateInvoiceRequest $request)
    {
        Log::info('SafeInvoiceController@storeAsync - Criando fatura de forma síncrona', [
            'idempotency_key' => $request->getIdempotencyKey(),
            'user_id' => auth()->id(),
        ]);

        try {
            // Executa o job de forma síncrona
            $job = new CreateInvoiceJobSafe(
                $request->validated(),
                $request->getIdempotencyKey()
            );
            $job->handle();

            // Se chegou aqui, sucesso - busca a fatura criada
            $invoice = Invoice::where('idempotency_key', $request->getIdempotencyKey())->first();

            if (!$invoice) {
                return response()->json([
                    'success' => false,
                    'error' => 'Fatura não encontrada após criação',
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Fatura criada com sucesso',
                'id' => $invoice->id,
                'idempotency_key' => $request->getIdempotencyKey(),
                'redirect' => route('admin.invoices.index'),
            ], 201);
        } catch (\Throwable $exception) {
            Log::error('SafeInvoiceController@storeAsync - Erro ao criar fatura', [
                'idempotency_key' => $request->getIdempotencyKey(),
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => $exception->getMessage(),
                'message' => 'Erro ao criar fatura',
            ], 500);
        }
    }

    /**
     * Verifica o status de uma invoice que está sendo criada
     * 
     * Respostas possíveis:
     * - 202: Ainda está sendo processada
     * - 200: Criada com sucesso
     * - 409: Ja existe (idempotência)
     * - 404: Não encontrada
     */
    public function checkStatus(string $idempotencyKey)
    {
        Log::debug('SafeInvoiceController@checkStatus', [
            'idempotency_key' => $idempotencyKey,
        ]);

        $invoice = Invoice::where('idempotency_key', $idempotencyKey)->first();

        if ($invoice) {
            return response()->json([
                'success' => true,
                'status' => 'completed',
                'invoice_id' => $invoice->id,
                'hash' => $invoice->hash,
                'total' => $invoice->total,
                'idempotency_key' => $idempotencyKey,
            ], 200);
        }

        // Ainda está sendo processada
        return response()->json([
            'success' => false,
            'status' => 'processing',
            'message' => 'Fatura está sendo criada',
            'idempotency_key' => $idempotencyKey,
        ], 202);
    }

    /**
     * Permite retry manual (gera novo idempotency_key)
     * 
     * Útil quando:
     * - Usuário deseja retentar após erro
     * - Primeira tentativa falhou
     */
    public function retryCreate(CreateInvoiceRequest $request)
    {
        $oldKey = $request->getIdempotencyKey();
        $newKey = $request->generateNewIdempotencyKey();

        Log::info('SafeInvoiceController@retryCreate - Retentando com nova chave', [
            'old_key' => $oldKey,
            'new_key' => $newKey,
        ]);

        try {
            // Executa o job de forma síncrona
            $job = new CreateInvoiceJobSafe(
                $request->validated(),
                $newKey
            );
            $job->handle();

            // Se chegou aqui, sucesso - busca a fatura criada
            $invoice = Invoice::where('idempotency_key', $newKey)->first();

            if (!$invoice) {
                return response()->json([
                    'success' => false,
                    'error' => 'Fatura não encontrada após criação',
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Fatura criada com sucesso',
                'id' => $invoice->id,
                'idempotency_key' => $newKey,
                'redirect' => route('admin.invoices.index'),
            ], 201);
        } catch (\Throwable $exception) {
            Log::error('SafeInvoiceController@retryCreate - Erro ao criar fatura', [
                'idempotency_key' => $newKey,
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => $exception->getMessage(),
                'message' => 'Erro ao criar fatura',
            ], 500);
        }
    }
}
