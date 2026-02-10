<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use App\Models\PaymentMethodsConfig;
use Illuminate\Support\Facades\Log;

class MercadopagoClient
{
    private string $apiKey;
    private string $baseUrl = 'https://api.mercadopago.com';
    private bool $useSandbox = false;

    public function __construct()
    {
        // Load from database PaymentMethodsConfig first, then fallback to .env
        $config = PaymentMethodsConfig::where('provider', 'mercadopago')
            ->where('is_active', true)
            ->first();

        if ($config) {
            $this->apiKey = decrypt($config->api_key);
            // Sandbox mode if configured in database
            if (!empty($config->webhook_config['environment']) && $config->webhook_config['environment'] === 'sandbox') {
                $this->useSandbox = true;
            }
        } else {
            // Fallback to .env
            $this->apiKey = config('services.mercadopago.access_token', '');
            $this->useSandbox = config('services.mercadopago.sandbox', false);
        }
    }

    /**
     * Create a payment preference (link for customer to pay)
     */
    public function createPaymentLink(float $value, string $description, string $invoiceId): array
    {
        $payload = [
            'items' => [
                [
                    'title' => $description,
                    'quantity' => 1,
                    'unit_price' => $value,
                ]
            ],
            'external_reference' => $invoiceId,
            'notification_url' => route('webhooks.mercadopago'),
            'back_urls' => [
                'success' => route('public.invoices.show', ['invoice' => $invoiceId]),
                'failure' => route('public.invoices.show', ['invoice' => $invoiceId]),
                'pending' => route('public.invoices.show', ['invoice' => $invoiceId]),
            ],
            'auto_return' => 'approved',
        ];

        return $this->request('post', '/checkout/preferences', $payload);
    }

    /**
     * Get payment details
     */
    public function getPayment(string $paymentId): array
    {
        return $this->request('get', "/v1/payments/{$paymentId}");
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
                Log::warning('Mercado Pago API error', [
                    'status' => $response->status(),
                    'response' => $response->json(),
                    'endpoint' => $endpoint
                ]);

                return [
                    'success' => false,
                    'error' => $response->json()['message'] ?? 'API request failed',
                    'data' => $response->json()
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
}
