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
     * Cria uma invoice de forma assíncrona via fila
     * 
     * Ideal para:
     * - Operações que podem ser processadas em background
     * - Escalabilidade em alta concorrência
     * - Melhor experiência UX (resposta imediata)
     * 
     * Retorna:
     * - idempotency_key para cliente rastrear status
     * - link para polling do status
     */
    public function storeAsync(CreateInvoiceRequest $request)
    {
        Log::info('SafeInvoiceController@storeAsync - Enfileirando', [
            'idempotency_key' => $request->getIdempotencyKey(),
            'user_id' => auth()->id(),
        ]);

        // Dispara o job para fila
        CreateInvoiceJobSafe::dispatch(
            $request->validated(),
            $request->getIdempotencyKey()
        )->onQueue('default');

        return response()->json([
            'success' => true,
            'message' => 'Fatura será criada em breve',
            'idempotency_key' => $request->getIdempotencyKey(),
            'status_url' => route('api.invoice.status', [
                'idempotency_key' => $request->getIdempotencyKey()
            ]),
            'polling_interval' => 2000, // milliseconds
        ], 202); // 202 Accepted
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
     * - Job falhou permanentemente
     */
    public function retryCreate(CreateInvoiceRequest $request)
    {
        $oldKey = $request->getIdempotencyKey();
        $newKey = $request->generateNewIdempotencyKey();

        Log::info('SafeInvoiceController@retryCreate - Retentando com nova chave', [
            'old_key' => $oldKey,
            'new_key' => $newKey,
        ]);

        // Despacha como job para fila
        CreateInvoiceJobSafe::dispatch(
            $request->validated(),
            $newKey
        )->onQueue('default');

        return response()->json([
            'success' => true,
            'message' => 'Tentativa de criação iniciada',
            'idempotency_key' => $newKey,
            'status_url' => route('api.invoice.status', [
                'idempotency_key' => $newKey
            ]),
        ], 202);
    }
}
