<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Webhook;
use App\Models\WebhookLog;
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
                    'secret' => \Illuminate\Support\Str::random(32),
                    'status' => 'inactive',
                    'max_retries' => 3,
                    'retry_delay' => 300,
                ]
            );

            if (!$webhook || !$webhook->id) {
                throw new \Exception('Webhook não foi criado ou não possui ID');
            }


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
                'webhook_name' => $webhook->name,
                'logs_count' => $logs->count(),
            ]);

            return Inertia::render('admin/webhooks/Index', [
                'webhook' => $webhook->toArray(),
                'logs' => $logs,
            ]);
        } catch (\Exception $e) {
            $errorMsg = 'Erro ao carregar webhook: ' . $e->getMessage();
            \Log::error('Webhook index error', [
                'error' => $errorMsg,
                'trace' => $e->getTraceAsString(),
            ]);
            
            // Retornar dados vazios para que o frontend saiba que há um erro
            return Inertia::render('admin/webhooks/Index', [
                'webhook' => [],
                'logs' => [],
                'error' => $errorMsg,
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
            \Log::info('sendExpiringInvoicesManually called', [
                'method' => $request->method(),
                'path' => $request->path(),
            ]);
            
            $service = app(\App\Services\Webhooks\ScheduledWebhookService::class);
            // Use default behavior (bypassEventSubscription = true)
            $result = $service->sendExpiringInvoices();

            \Log::info('sendExpiringInvoicesManually result', [
                'success' => $result['success'],
                'message' => $result['message'],
                'invoices_count' => $result['invoices_count'] ?? 0,
            ]);

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                    'count' => $result['invoices_count'],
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
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Enviar webhook de orçamentos expirando manualmente
     */
    public function sendExpiringEstimatesManually(Request $request)
    {
        try {
            \Log::info('sendExpiringEstimatesManually called', [
                'method' => $request->method(),
                'path' => $request->path(),
            ]);
            
            $service = app(\App\Services\Webhooks\ScheduledWebhookService::class);
            // Use default behavior (bypassEventSubscription = true)
            $result = $service->sendExpiringEstimates();

            \Log::info('sendExpiringEstimatesManually result', [
                'success' => $result['success'],
                'message' => $result['message'],
                'estimates_count' => $result['estimates_count'] ?? 0,
            ]);

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                    'count' => $result['estimates_count'],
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
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Testar envio de lembretes via webhook
     */
    public function testReminders(Webhook $webhook)
    {
        try {
            // Validar URL
            if (empty($webhook->url)) {
                return response()->json([
                    'success' => false,
                    'message' => '❌ URL do webhook não configurada'
                ], 422);
            }

            // Buscar lembretes não enviados ou para testes
            $reminders = \App\Models\Reminder::query()
                ->with(['lead', 'company'])
                ->limit(5)
                ->get();

            if ($reminders->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => '⚠️ Não há lembretes para testar'
                ], 422);
            }

            // Construir payload de teste com lembretes
            $payload = [
                'event' => 'reminder.test',
                'timestamp' => now()->toIso8601String(),
                'webhook_id' => $webhook->ulid,
                'test' => true,
                'reminders_count' => $reminders->count(),
                'data' => $reminders->map(function ($reminder) {
                    if ($reminder->lead_id && $reminder->lead) {
                        return [
                            'type' => 'lead',
                            'reminder_id' => $reminder->id,
                            'text' => $reminder->description,
                            'name' => $reminder->lead->name,
                            'phone' => $reminder->lead->phone,
                            'email' => $reminder->lead->email,
                            'reminder_datetime' => $reminder->reminder_datetime->toIso8601String(),
                        ];
                    } elseif ($reminder->company_id && $reminder->company) {
                        return [
                            'type' => 'company',
                            'reminder_id' => $reminder->id,
                            'text' => $reminder->description,
                            'name' => $reminder->company->name,
                            'phone' => $reminder->company->phone,
                            'email' => $reminder->company->email ?? '',
                            'reminder_datetime' => $reminder->reminder_datetime->toIso8601String(),
                        ];
                    }
                    return null;
                })->filter()->values()->all(),
            ];

            // Enviar webhook
            $headers = [
                'Content-Type' => 'application/json',
                'User-Agent' => 'Squagi-Webhooks/1.0',
                'X-Webhook-ID' => $webhook->ulid,
                'X-Delivery-ID' => 'test-reminder-' . time(),
            ];

            \Log::info('Testando webhook de lembretes', [
                'webhook_id' => $webhook->id,
                'url' => $webhook->url,
                'reminders_count' => $reminders->count(),
            ]);

            $response = \Illuminate\Support\Facades\Http::withHeaders($headers)
                ->timeout(30)
                ->withoutVerifying()
                ->post($webhook->url, $payload);

            \Log::info('Resposta do webhook de lembretes', [
                'webhook_id' => $webhook->id,
                'status' => $response->status(),
            ]);

            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'message' => "✅ Teste de lembretes enviado com sucesso! Status: {$response->status()}",
                    'reminders_count' => $reminders->count(),
                    'response' => $response->json() ?? $response->body()
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => "❌ Webhook respondeu com erro HTTP {$response->status()}",
                    'response' => $response->body()
                ], 422);
            }

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            \Log::error('Erro de conexão ao testar webhook de lembretes', [
                'webhook_id' => $webhook->id,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => '❌ Erro de conexão: Não conseguiu se conectar à URL'
            ], 422);

        } catch (\Exception $e) {
            \Log::error('Erro ao testar webhook de lembretes', [
                'webhook_id' => $webhook->id,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => '❌ Erro: ' . $e->getMessage()
            ], 422);
        }
    }
}


