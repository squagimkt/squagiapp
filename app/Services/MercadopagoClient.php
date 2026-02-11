<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use App\Models\PaymentMethodsConfig;
use Illuminate\Support\Facades\Log;

class MercadopagoClient
{
    private string $apiKey;
    private string $baseUrl;
    private ?string $userId = null;
    private ?string $posId = null;

    public function __construct()
    {
        // Load from database PaymentMethodsConfig first, then fallback to .env
        $config = PaymentMethodsConfig::where('provider', 'mercadopago')
            ->where('is_active', true)
            ->first();

        if ($config && $config->api_key) {
            // Use database credentials
            $this->apiKey = $config->api_key;
            $this->baseUrl = 'https://api.mercadopago.com';
            
            $this->userId = $config->webhook_config['user_id'] ?? null;
            $this->posId = $config->webhook_config['pos_id'] ?? null;
            
            Log::info('MercadopagoClient: Using credentials from database');
        } else {
            // Fallback to .env
            Log::warning('MercadopagoClient: Database config not found or inactive, using .env', [
                'config_exists' => $config ? 'yes' : 'no',
                'is_active' => $config ? ($config->is_active ? 'yes' : 'no') : 'n/a',
                'has_api_key' => $config && $config->api_key ? 'yes' : 'no'
            ]);
            
            $this->apiKey = config('services.mercadopago.access_token', '');
            $this->userId = config('services.mercadopago.user_id');
            $this->posId = config('services.mercadopago.pos_id');
            // Always use production endpoint
            $this->baseUrl = 'https://api.mercadopago.com';
        }

        Log::info('Mercado Pago Client Initialized', [
            'base_url' => $this->baseUrl,
            'has_api_key' => !empty($this->apiKey) ? 'yes' : 'NO - EMPTY!' 
        ]);
    }

    /**
     * Create a payment preference (link for customer to pay)
     * This generates a Payment Link with QR Code PIX
     * 
     * Uses /checkout/preferences endpoint which is correct for e-commerce
     */
    public function createPaymentLink(float $value, string $description, string $invoiceId): array
    {
        // Build return URL - use full URL for back_urls as required by Mercado Pago
        $appUrl = rtrim(config('app.url'), '/');
        $returnUrl = $appUrl . '/invoices/' . $invoiceId;
        $notificationUrl = $appUrl . '/webhooks/mercadopago';
        
        $payload = [
            'items' => [
                [
                    'title' => $description,
                    'quantity' => 1,
                    'unit_price' => (float) $value,
                ]
            ],
            'external_reference' => $invoiceId,
            'notification_url' => $notificationUrl,
            'back_urls' => [
                'success' => $returnUrl,
                'failure' => $returnUrl,
                'pending' => $returnUrl,
            ],
            // Note: auto_return is set to 'approved' but requires valid back_urls
            'auto_return' => 'approved',
        ];

        Log::info('Mercado Pago: Creating Payment Link', [
            'invoice_id' => $invoiceId,
            'amount' => $value,
            'endpoint' => '/checkout/preferences',
            'return_url' => $returnUrl,
            'notification_url' => $notificationUrl,
        ]);

        return $this->request('post', '/checkout/preferences', $payload);
    }

    /**
     * Generate QR Code from Payment Link (PIX copy-paste code)
     * After creating a payment preference, extract the QR code data
     * 
     * Uses the payment link to generate a static QR code
     */
    public function generateQrCodeFromLink(string $paymentUrl): array
    {
        try {
            // The payment URL can be encoded as a QR code directly
            // Mercado Pago returns the URL, we just need to encode it
            
            // For PIX, Mercado Pago usually returns the QR code with copy-paste code
            // We can also generate a QR code from the payment URL itself
            
            if (empty($paymentUrl)) {
                return [
                    'success' => false,
                    'error' => 'Payment URL is empty',
                    'data' => null
                ];
            }

            Log::info('Mercado Pago: Generated QR Code from Payment Link', [
                'payment_url' => $paymentUrl,
            ]);

            return [
                'success' => true,
                'data' => [
                    'qr_url' => $paymentUrl,
                    'type' => 'payment_link',
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Mercado Pago: Failed to generate QR from link', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * Get PIX payment details (to track payment status)
     * Use this to check if payment was completed
     */
    public function getPaymentDetails(string $externalReference): array
    {
        try {
            // Search for payment by external reference (invoice hash)
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->withOptions(['verify' => env('APP_ENV') !== 'production'])
            ->get($this->baseUrl . '/v1/payments/search', [
                'external_reference' => $externalReference,
                'sort' => 'date_created',
                'criteria' => 'desc',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                Log::info('Mercado Pago: Payment details retrieved', [
                    'external_reference' => $externalReference,
                    'results_count' => count($data['results'] ?? []),
                ]);

                return [
                    'success' => true,
                    'data' => $data,
                ];
            }

            return [
                'success' => false,
                'error' => 'Failed to fetch payment details',
                'data' => $response->json(),
            ];
        } catch (\Exception $e) {
            Log::error('Mercado Pago: Exception fetching payment details', [
                'error' => $e->getMessage(),
                'external_reference' => $externalReference,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
            ];
        }
    }

    /**
     * Get payment details
     */
    public function getPayment(string $paymentId): array
    {
        return $this->request('get', "/v1/payments/{$paymentId}");
    }

    /**
     * Get order details
     */
    public function getOrder(string $orderId): array
    {
        return $this->request('get', "/v1/merchant_orders/{$orderId}");
    }

    /**
     * Get preference details
     */
    public function getPreference(string $preferenceId): array
    {
        return $this->request('get', "/checkout/preferences/{$preferenceId}");
    }

    /**
     * Test API connection
     */
    public function testConnection(): array
    {
        return $this->request('get', '/v1/users/me');
    }

    /**
     * Make HTTP request to Mercado Pago API
     */
    private function request(string $method, string $endpoint, ?array $payload = null): array
    {
        try {
            $url = $this->baseUrl . $endpoint;

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->withOptions(['verify' => env('APP_ENV') !== 'production']);

            if ($method === 'get') {
                $response = $response->get($url);
            } elseif ($method === 'post') {
                $response = $response->post($url, $payload);
            } elseif ($method === 'put') {
                $response = $response->put($url, $payload);
            } else {
                return [
                    'success' => false,
                    'error' => 'Invalid HTTP method',
                    'data' => null
                ];
            }

            if ($response->failed()) {
                $jsonResponse = $response->json();
                $errorMessage = $jsonResponse['message'] ?? 'API request failed';
                
                // Provide better error messages for auth issues
                if ($response->status() === 401) {
                    $errorMessage = 'Access Token inválido ou expirado. Acesse as configurações de pagamento para atualizá-lo.';
                } elseif ($response->status() === 403) {
                    if (isset($jsonResponse['code']) && $jsonResponse['code'] === 'PA_UNAUTHORIZED_RESULT_FROM_POLICIES') {
                        $errorMessage = 'Access Token sem permissões. Verifique se o token tem permissão para criar payment links e QR codes.';
                    } else {
                        $errorMessage = 'Acesso negado. Verifique as permissões do Access Token.';
                    }
                }
                
                Log::warning('Mercado Pago API error', [
                    'status' => $response->status(),
                    'response' => $jsonResponse,
                    'endpoint' => $endpoint
                ]);

                return [
                    'success' => false,
                    'error' => $errorMessage,
                    'data' => $jsonResponse
                ];
            }

            return [
                'success' => true,
                'status' => $response->status(),
                'data' => $response->json()
            ];
        } catch (\Exception $e) {
            Log::error('Mercado Pago API exception', [
                'error' => $e->getMessage(),
                'endpoint' => $endpoint
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * Create a PIX payment using Payments API (Transparent Checkout - no redirect)
     * Returns QR code and copy-paste code directly
     * 
     * IMPORTANTE: Este método requer permissões especiais na conta Mercado Pago
     * Para Transparent Checkout com PIX funcionar, a conta deve estar habilitada
     * e a chave deve estar em Produção (não Sandbox)
     */
    public function createPixOrder(array $orderData): array
    {
        try {
            // Prepare PIX payment payload
            $appUrl = rtrim(config('app.url'), '/');
            $notificationUrl = $appUrl . '/webhooks/mercadopago';
            
            // Para Transparent Checkout com PIX, use dados mínimos
            // Não inclua dados de identidade fictícios (CPF 00000000000)
            // pois o Mercado Pago rejeita
            $payload = [
                'transaction_amount' => (float) $orderData['amount'],
                'description' => $orderData['description'] ?? 'Pagamento de Fatura',
                'payment_method_id' => 'pix',
                'payer' => [
                    'email' => $orderData['payer_email'] ?? 'customer@example.com',
                    'first_name' => 'Cliente',
                    'last_name' => 'SQUAGI',
                ],
                'external_reference' => $orderData['external_reference'] ?? null,
                'notification_url' => $notificationUrl,
            ];

            Log::info('Mercado Pago: Creating PIX payment', [
                'amount' => $orderData['amount'],
                'external_reference' => $orderData['external_reference'] ?? null,
                'notification_url' => $notificationUrl,
                'endpoint' => '/v1/payments',
                'api_key_first_20_chars' => substr($this->apiKey, 0, 20),
                'api_key_last_20_chars' => substr($this->apiKey, -20),
                'api_key_length' => strlen($this->apiKey),
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'X-Idempotency-Key' => $orderData['external_reference'] ?? uniqid(),
            ])->withOptions(['verify' => env('APP_ENV') !== 'production'])
            ->post($this->baseUrl . '/v1/payments', $payload);

            if ($response->failed()) {
                $errorData = $response->json();
                $errorMessage = $errorData['message'] ?? 'Erro ao criar pagamento PIX';
                
                // Se for erro de API, tenta extrair a mensagem de erro melhor
                if (isset($errorData['cause']) && is_array($errorData['cause'])) {
                    $causes = $errorData['cause'];
                    if (isset($causes[0]['description'])) {
                        $errorMessage = $causes[0]['description'];
                    }
                }

                Log::error('Mercado Pago: Failed to create PIX payment', [
                    'status' => $response->status(),
                    'error' => $errorData,
                    'payload' => $payload,
                ]);

                return [
                    'success' => false,
                    'error' => $errorMessage,
                    'data' => $errorData,
                ];
            }

            $paymentResult = $response->json();
            $paymentId = $paymentResult['id'] ?? null;

            if (!$paymentId) {
                Log::error('Mercado Pago: Payment response missing ID', [
                    'response' => $paymentResult,
                ]);

                return [
                    'success' => false,
                    'error' => 'Resposta da API inválida',
                    'data' => $paymentResult,
                ];
            }

            // Extract QR code information from point_of_interaction
            $pixData = $paymentResult['point_of_interaction']['transaction_data'] ?? null;
            
            Log::info('Mercado Pago: QR Code extraction', [
                'pixData_exists' => !!$pixData,
                'pixData' => $pixData ? 'QR Code data found' : 'No QR code data',
                'full_response_keys' => array_keys($paymentResult),
                'point_of_interaction' => $paymentResult['point_of_interaction'] ?? 'MISSING',
            ]);
            
            if (!$pixData) {
                Log::warning('Mercado Pago: Payment created but no QR code data', [
                    'payment_id' => $paymentId,
                    'payment_status' => $paymentResult['status'] ?? null,
                    'response' => $paymentResult,
                ]);

                return [
                    'success' => false,
                    'error' => 'Dados do QR Code não disponíveis na resposta',
                    'data' => $paymentResult,
                ];
            }

            Log::info('Mercado Pago: PIX payment created successfully', [
                'payment_id' => $paymentId,
                'external_reference' => $orderData['external_reference'] ?? null,
                'status' => $paymentResult['status'] ?? null,
            ]);

            return [
                'success' => true,
                'data' => [
                    'order_id' => $paymentId, // Use payment ID as order ID
                    'payment_id' => $paymentId,
                    'qr_code' => $pixData['qr_code_base64'] ?? null,
                    'qr_code_base64' => $pixData['qr_code_base64'] ?? null,
                    'copy_paste_code' => $pixData['qr_code'] ?? null,
                    'expires_at' => $paymentResult['date_of_expiration'] ?? null,
                    'status' => $paymentResult['status'] ?? null,
                    'type' => 'pix_transparent',
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Mercado Pago: Exception creating PIX payment', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null
            ];
        }
    }
}
