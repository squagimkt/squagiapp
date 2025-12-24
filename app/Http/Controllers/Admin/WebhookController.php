<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Webhook;
use App\Models\WebhookLog;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WebhookController extends Controller
{
    /**
     * Display webhook configuration page (Sistema Webhook Único)
     * Redireciona para a edição do webhook único do sistema
     */
    public function index()
    {
        try {
            // Buscar ou criar o webhook único do sistema
            $webhook = Webhook::firstOrCreate(
                ['name' => 'Sistema'],
                [
                    'description' => 'Webhook único do sistema para notificações globais',
                    'url' => '',
                    'status' => 'inactive',
                    'events' => [],
                    'max_retries' => 3,
                    'retry_delay' => 300,
                ]
            );

            // Buscar eventos ativos, caso nenhum ativo encontrado, retorna todos
            $events = WebhookEvent::active()->get();
            if ($events->isEmpty()) {
                $events = WebhookEvent::all();
            }
            
            // Transformar eventos para formato esperado pelo frontend
            $eventsFormatted = $events->map(function ($event) {
                return [
                    'id' => $event->id,
                    'key' => $event->key,
                    'name' => $event->name,
                    'description' => $event->description,
                    'entity_type' => $event->entity_type,
                    'action' => $event->action,
                ];
            })->values();
            
            $logs = WebhookLog::where('webhook_id', $webhook->id)
                ->latest()
                ->limit(50)
                ->get();

            // Calcular estatísticas
            $totalDelivered = WebhookLog::where('webhook_id', $webhook->id)
                ->where('status', 'delivered')
                ->count();
            
            $totalFailed = WebhookLog::where('webhook_id', $webhook->id)
                ->where('status', 'failed')
                ->count();

            // Adicionar estatísticas ao webhook
            $webhook->total_delivered = $totalDelivered;
            $webhook->total_failed = $totalFailed;

            \Log::debug('Webhook page loaded', [
                'webhook_id' => $webhook->id,
                'events_count' => $events->count(),
                'logs_count' => $logs->count(),
            ]);

            return Inertia::render('admin/webhooks/Index', [
                'webhook' => $webhook,
                'events' => $eventsFormatted,
                'logs' => $logs,
            ]);
        } catch (\Exception $e) {
            \Log::error('Webhook index error: ' . $e->getMessage());
            return Inertia::render('admin/webhooks/Index', [
                'webhook' => null,
                'events' => [],
                'logs' => [],
                'error' => 'Erro ao carregar webhook: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Show webhook details - redireciona para index (webhook único)
     */
    public function show(Webhook $webhook)
    {
        return redirect()->route('admin.webhooks.index');
    }

    /**
     * Store a new webhook - não utilizado (webhook único já existe)
     */
    public function store(Request $request)
    {
        return redirect()->route('admin.webhooks.index');
    }

    /**
     * Update webhook
     */
    public function update(Request $request, Webhook $webhook)
    {
        try {
            \Log::debug('Webhook update request', [
                'webhook_id' => $webhook->id,
                'method' => $request->method(),
                'content_type' => $request->header('content-type'),
                'accept' => $request->header('accept'),
                'data' => $request->all(),
            ]);

            $validated = $request->validate([
                'url' => 'required|url|max:2048',
                'status' => 'required|in:active,inactive',
                'events' => 'required|array|min:1',
                'events.*' => 'string',
                'max_retries' => 'nullable|integer|min:1|max:10',
                'retry_delay' => 'nullable|integer|min:60|max:3600',
                'headers' => 'nullable|array',
            ]);

            $webhook->update($validated);

            // Always return JSON for PATCH requests
            return response()->json([
                'success' => true,
                'message' => 'Webhook atualizado com sucesso!',
                'webhook' => $webhook,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Webhook validation error', [
                'webhook_id' => $webhook->id,
                'errors' => $e->errors(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro de validação',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Webhook update error', [
                'webhook_id' => $webhook->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao atualizar webhook: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Delete webhook
     */
    public function destroy(Webhook $webhook)
    {
        $webhook->delete();

        return redirect()->route('admin.webhooks.index')
            ->with('success', 'Webhook deletado com sucesso!');
    }

    /**
     * Reactivate disabled webhook
     */
    public function reactivate(Webhook $webhook)
    {
        $webhook->reactivate();

        return redirect()->back()
            ->with('success', 'Webhook reativado com sucesso!');
    }

    /**
     * Test webhook with sample payload
     */
    public function test(Webhook $webhook)
    {
        try {
            // Validar URL
            if (empty($webhook->url)) {
                return response()->json([
                    'success' => false,
                    'message' => '❌ URL do webhook não configurada'
                ], 422);
            }

            // Payload de teste simples
            $payload = [
                'event' => 'test.event',
                'timestamp' => now()->toIso8601String(),
                'webhook_id' => $webhook->ulid,
                'data' => [
                    'test' => true,
                    'message' => 'Teste de webhook do Laravel',
                ],
            ];

            // Enviar diretamente via HTTP
            $headers = [
                'Content-Type' => 'application/json',
                'User-Agent' => 'Squagi-Webhooks/1.0',
                'X-Webhook-ID' => $webhook->ulid,
                'X-Delivery-ID' => 'test-' . time(),
            ];

            \Log::info('Testando webhook', [
                'webhook_id' => $webhook->id,
                'url' => $webhook->url,
                'headers' => $headers,
                'payload' => $payload,
            ]);

            $response = \Illuminate\Support\Facades\Http::withHeaders($headers)
                ->timeout(30)
                ->withoutVerifying() // Ignorar verificação de certificado SSL
                ->post($webhook->url, $payload);

            \Log::info('Resposta do webhook', [
                'webhook_id' => $webhook->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'message' => '✅ Teste enviado com sucesso! Status: ' . $response->status(),
                    'response' => $response->json() ?? $response->body()
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => '❌ Webhook respondeu com erro HTTP ' . $response->status(),
                    'response' => $response->body()
                ], 422);
            }

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            \Log::error('Erro de conexão ao testar webhook', [
                'webhook_id' => $webhook->id,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => '❌ Erro de conexão: Não conseguiu se conectar à URL'
            ], 422);

        } catch (\Illuminate\Http\Client\RequestException $e) {
            \Log::error('Erro na requisição do webhook', [
                'webhook_id' => $webhook->id,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => '❌ Erro na requisição: ' . $e->getMessage()
            ], 422);

        } catch (\Exception $e) {
            \Log::error('Erro ao testar webhook', [
                'webhook_id' => $webhook->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => '❌ Erro: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * View webhook logs
     */
    public function logs(Webhook $webhook)
    {
        $logs = WebhookLog::where('webhook_id', $webhook->id)
            ->orderByDesc('created_at')
            ->paginate(30);

        return Inertia::render('admin/webhooks/Logs', [
            'webhook' => $webhook,
            'logs' => $logs,
        ]);
    }

    /**
     * Retry a specific log
     */
    public function retryLog(WebhookLog $log)
    {
        $log->retry();

        return redirect()->back()
            ->with('success', 'Log enfileirado para retry!');
    }

    /**
     * Enviar webhook de faturas vencendo manualmente
     */
    public function sendExpiringInvoicesManually(Request $request)
    {
        try {
            $service = app(\App\Services\Webhooks\ScheduledWebhookService::class);
            $result = $service->sendExpiringInvoices();

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                    'data' => $result,
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Erro ao enviar webhook de faturas vencendo', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Enviar webhook de orçamentos expirando manualmente
     */
    public function sendExpiringEstimatesManually(Request $request)
    {
        try {
            $service = app(\App\Services\Webhooks\ScheduledWebhookService::class);
            $result = $service->sendExpiringEstimates();

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                    'data' => $result,
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Erro ao enviar webhook de orçamentos expirando', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro: ' . $e->getMessage(),
            ], 422);
        }
    }
}

