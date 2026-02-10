<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethodsConfig;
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

        return response()->json([
            'success' => true,
            'data' => [
                'provider' => $config->provider,
                'environment' => $config->environment,
                'is_active' => $config->is_active,
                'webhook_config' => $config->webhook_config,
                // Não retornamos a chave de API por segurança
                'has_api_key' => !empty($config->api_key),
            ],
        ]);
    }

    /**
     * Salvar ou atualizar configuração de um provider
     */
    public function store(Request $request, string $provider)
    {
        try {
            $validated = $request->validate([
                'api_key' => 'nullable|string|min:10',
                'secret_key' => 'nullable|string',
                'environment' => 'required|in:production,sandbox',
                'is_active' => 'boolean',
            ]);

            $config = PaymentMethodsConfig::firstOrCreate(
                ['provider' => $provider],
                array_merge($validated, ['provider' => $provider])
            );

            // Se a chave não foi fornecida, manter a existente
            if (!empty($validated['api_key'])) {
                $config->api_key = $validated['api_key'];
            }

            if (!empty($validated['secret_key'])) {
                $config->secret_key = $validated['secret_key'];
            }

            $config->environment = $validated['environment'];
            $config->is_active = $validated['is_active'] ?? false;
            $config->save();

            Log::info("Payment method config updated", [
                'provider' => $provider,
                'environment' => $config->environment,
                'is_active' => $config->is_active,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Configuração salva com sucesso',
                'data' => [
                    'provider' => $config->provider,
                    'environment' => $config->environment,
                    'is_active' => $config->is_active,
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro na validação',
                'errors' => $e->errors(),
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
                $response = \Illuminate\Support\Facades\Http::withHeaders([
                    'Authorization' => 'Bearer ' . $config->api_key,
                ])->timeout(5)->get($config->environment === 'sandbox'
                    ? 'https://sandbox.asaas.com/api/v3/myAccount'
                    : 'https://api.asaas.com/api/v3/myAccount'
                );

                if ($response->successful()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Conexão com Asaas bem-sucedida',
                        'data' => $response->json(),
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Erro ao conectar com Asaas: ' . $response->status(),
                    ], 400);
                }
            }

            // Para Mercado Pago, testar credenciais
            if ($provider === 'mercadopago') {
                $response = \Illuminate\Support\Facades\Http::withHeaders([
                    'Authorization' => 'Bearer ' . $config->api_key,
                ])->timeout(5)->get('https://api.mercadopago.com/v1/users/me');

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
}
