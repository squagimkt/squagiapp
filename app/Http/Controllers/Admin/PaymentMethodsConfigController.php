<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethodsConfig;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentMethodsConfigController extends Controller
{
    /**
     * Obter configuração de um provider específico
     */
    public function show(string $provider)
    {
        $config = PaymentMethodsConfig::getByProvider($provider);

        if (!$config) {
            return response()->json([
                'success' => false,
                'message' => 'Configuração não encontrada',
            ], 404);
        }

        // Helper function to mask/preview credentials
        $maskValue = function($value) {
            if (empty($value)) return null;
            $length = strlen($value);
            if ($length <= 8) return str_repeat('*', $length);
            return substr($value, 0, 4) . '...' . substr($value, -4);
        };

        return response()->json([
            'success' => true,
            'data' => [
                'provider' => $config->provider,
                'environment' => $config->environment,
                'current_environment' => $config->current_environment,
                'is_active' => $config->is_active,
                'webhook_config' => $config->webhook_config,
                // Retornar preview mascarado das credenciais (seguro + informativo)
                'has_api_key' => !empty($config->api_key),
                'has_secret_key' => !empty($config->secret_key),
                'api_key_preview' => $maskValue($config->api_key),
                'secret_key_preview' => $maskValue($config->secret_key),
            ],
        ]);
    }

    /**
     * Salvar ou atualizar configuração de um provider
     */
    public function store(Request $request, string $provider)
    {
        try {
            // Regras de validação por provider
            $rules = [
                'is_active' => 'boolean',
                // Production credentials
                'api_key' => 'nullable|string|min:10',
                'secret_key' => 'nullable|string|min:10',
            ];

            $validator = \Illuminate\Support\Facades\Validator::make(
                $request->all(),
                $rules
            );

            if ($validator->fails()) {
                throw new \Illuminate\Validation\ValidationException($validator);
            }

            $validated = $validator->validated();

            $config = PaymentMethodsConfig::firstOrCreate(
                ['provider' => $provider],
                ['provider' => $provider]
            );

            // Update production credentials if provided
            if (!empty($validated['api_key'])) {
                $config->api_key = $validated['api_key'];
            }
            if (!empty($validated['secret_key'])) {
                $config->secret_key = $validated['secret_key'];
            }

            // Always use production environment
            $config->current_environment = 'production';

            // If credentials are provided, ALWAYS activate the provider
            if (!empty($validated['api_key'])) {
                $config->is_active = true;
            } else {
                $config->is_active = $validated['is_active'] ?? false;
            }
            $config->save();

            Log::info("Payment method config updated", [
                'provider' => $provider,
                'current_environment' => $config->current_environment,
                'is_active' => $config->is_active,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Configuração salva com sucesso',
                'data' => [
                    'provider' => $config->provider,
                    'current_environment' => $config->current_environment,
                    'is_active' => $config->is_active,
                    'has_api_key' => !empty($config->api_key),
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $errors = $e->errors();
            $message = 'Erro na validação';
            
            return response()->json([
                'success' => false,
                'message' => $message,
                'errors' => $errors,
            ], 422);
        } catch (\Exception $e) {
            Log::error('Payment method config error', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao salvar configuração',
            ], 500);
        }
    }

    /**
     * Testar conexão com o provider
     */
    public function test(Request $request, string $provider)
    {
        try {
            $config = PaymentMethodsConfig::getByProvider($provider);

            if (!$config || !$config->is_active || !$config->api_key) {
                return response()->json([
                    'success' => false,
                    'message' => 'Provider não está configurado',
                ], 400);
            }

            // Para Asaas, fazer uma requisição simples de teste
            if ($provider === 'asaas') {
                $selectedUrl = $config->environment === 'sandbox'
                    ? 'https://sandbox.asaas.com/v3/customers?limit=1'
                    : 'https://api.asaas.com/v3/customers?limit=1';
                
                $response = \Illuminate\Support\Facades\Http::withHeaders([
                    'access_token' => $config->api_key,
                ])->timeout(5)->withoutVerifying()->get($selectedUrl);

                if ($response->successful()) {
                    // Agora testar o ambiente OPOSTO para validar se a chave é do ambiente certo
                    $oppositeUrl = $config->environment === 'sandbox'
                        ? 'https://api.asaas.com/v3/customers?limit=1'
                        : 'https://sandbox.asaas.com/v3/customers?limit=1';
                    
                    $oppositeResponse = \Illuminate\Support\Facades\Http::withHeaders([
                        'access_token' => $config->api_key,
                    ])->timeout(5)->withoutVerifying()->get($oppositeUrl);
                    
                    $message = 'Conexão com Asaas bem-sucedida';
                    $warning = null;
                    
                    // Se funcionar em AMBOS os ambientes, avisar o usuário
                    if ($oppositeResponse->successful()) {
                        $warning = 'ATENÇÃO: A chave está funcionando em ambos os ambientes (sandbox e produção). Verifique se está usando a chave CORRETA para o ambiente ' . strtoupper($config->environment) . '.';
                    }
                    
                    return response()->json([
                        'success' => true,
                        'message' => $message,
                        'warning' => $warning,
                        'environment' => $config->environment,
                        'data' => $response->json(),
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Erro ao conectar com Asaas: ' . $response->status() . '. Verifique se a chave é do ambiente "' . $config->environment . '" selecionado.',
                    ], 400);
                }
            }

            // Para Mercado Pago, testar credenciais
            if ($provider === 'mercadopago') {
                $response = \Illuminate\Support\Facades\Http::withHeaders([
                    'Authorization' => 'Bearer ' . $config->api_key,
                ])->timeout(5)->withoutVerifying()->get('https://api.mercadopago.com/v1/users/me');

                if ($response->successful()) {
                    $data = $response->json();
                    return response()->json([
                        'success' => true,
                        'message' => 'Conexão com Mercado Pago bem-sucedida',
                        'data' => [
                            'id' => $data['id'] ?? '',
                            'email' => $data['email'] ?? '',
                        ],
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Erro ao conectar com Mercado Pago: ' . $response->status(),
                    ], 400);
                }
            }

            return response()->json([
                'success' => false,
                'message' => 'Provider não suportado para teste',
            ], 400);
        } catch (\Exception $e) {
            Log::error('Payment method test error', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao testar conexão: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obter configurações gerais (como meio de pagamento padrão)
     */
    public function getGeneralSettings()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'default_payment_method' => Setting::getDefaultPaymentMethod(),
                'available_methods' => ['mercadopago', 'asaas'],
            ],
        ]);
    }

    /**
     * Salvar configurações gerais
     */
    public function storeGeneralSettings(Request $request)
    {
        try {
            $validated = $request->validate([
                'default_payment_method' => 'required|in:mercadopago,asaas',
            ]);

            // Get current method before update
            $previousMethod = Setting::getDefaultPaymentMethod();
            $newMethod = $validated['default_payment_method'];

            // Set the new method
            Setting::setDefaultPaymentMethod($newMethod);

            // If payment method was changed, clean up records from the previous method
            if ($previousMethod !== $newMethod) {
                $this->cleanupPreviousPaymentRecords($previousMethod);
            }

            Log::info('General payment settings updated', [
                'previous_method' => $previousMethod,
                'new_method' => $newMethod,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Configurações gerais salvas com sucesso. Faturas pendentes foram migradas para o novo método de pagamento.',
                'data' => [
                    'default_payment_method' => $newMethod,
                    'previous_method' => $previousMethod,
                    'cleanup_performed' => $previousMethod !== $newMethod,
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro na validação',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('General settings error', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao salvar configurações',
            ], 500);
        }
    }

    /**
     * Clean up payment records from the previous method for pending invoices
     */
    private function cleanupPreviousPaymentRecords(string $previousMethod)
    {
        try {
            if ($previousMethod === 'asaas') {
                // Delete all Asaas records from pending invoices
                $invoices = \App\Models\Invoice::whereIn('status', ['pending', 'overdue', 'partial'])
                    ->whereHas('asaas')
                    ->get();

                $deletedCount = 0;
                foreach ($invoices as $invoice) {
                    $asaasRecords = $invoice->asaas;
                    foreach ($asaasRecords as $record) {
                        $record->delete();
                        $deletedCount++;
                    }
                }

                if ($deletedCount > 0) {
                    Log::info('Asaas records cleanup completed', [
                        'deleted_count' => $deletedCount,
                        'affected_invoices' => $invoices->count(),
                    ]);
                }
            } elseif ($previousMethod === 'mercadopago') {
                // Delete all Mercado Pago records from pending invoices
                $invoices = \App\Models\Invoice::whereIn('status', ['pending', 'overdue', 'partial'])
                    ->whereHas('mercadopago')
                    ->get();

                $deletedCount = 0;
                foreach ($invoices as $invoice) {
                    $mercadopagoRecords = $invoice->mercadopago;
                    foreach ($mercadopagoRecords as $record) {
                        $record->delete();
                        $deletedCount++;
                    }
                }

                if ($deletedCount > 0) {
                    Log::info('Mercado Pago records cleanup completed', [
                        'deleted_count' => $deletedCount,
                        'affected_invoices' => $invoices->count(),
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error('Cleanup payment records error', [
                'previous_method' => $previousMethod,
                'error' => $e->getMessage(),
            ]);
            // Don't throw - just log the error
        }
    }

    /**
     * Salvar configurações avançadas do Mercado Pago (user_id, pos_id, etc)
     */
    public function saveMercadopagoAdvanced(Request $request)
    {
        try {
            $validated = $request->validate([
                'user_id' => 'required|string|min:1',
                'pos_id' => 'required|string|min:1',
            ], [
                'user_id.required' => 'User ID do Mercado Pago é obrigatório',
                'pos_id.required' => 'POS External ID do Mercado Pago é obrigatório',
            ]);

            $config = PaymentMethodsConfig::where('provider', 'mercadopago')
                ->where('is_active', true)
                ->firstOrFail();

            // Update webhook_config with the new values
            $webhookConfig = $config->webhook_config ?? [];
            $webhookConfig['user_id'] = $validated['user_id'];
            $webhookConfig['pos_id'] = $validated['pos_id'];
            
            $config->webhook_config = $webhookConfig;
            $config->save();

            Log::info('Mercado Pago advanced settings updated', [
                'has_user_id' => !empty($validated['user_id']),
                'has_pos_id' => !empty($validated['pos_id']),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Configurações avançadas do Mercado Pago salvas com sucesso',
                'data' => [
                    'user_id' => $validated['user_id'],
                    'pos_id' => $validated['pos_id'],
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro na validação',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Mercado Pago advanced settings error', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao salvar configurações avançadas do Mercado Pago',
            ], 500);
        }
    }
}
