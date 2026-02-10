<?php

namespace App\Services;

use App\Models\PaymentMethodsConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AsaasClient
{
    protected string $apiKey;
    protected string $baseUrl;
    /**
     * verify can be: true (default), false (disable verification), or string path to cacert bundle
     * @var bool|string
     */
    protected $verify;

    public function __construct()
    {
        // 1. Tentar carregar da configuração salva no banco
        $dbConfig = PaymentMethodsConfig::getByProvider('asaas');
        
        if ($dbConfig && $dbConfig->is_active && $dbConfig->api_key) {
            // Use only production credentials
            $this->apiKey = $dbConfig->api_key;
            $baseUrlDefault = 'https://api.asaas.com';
            Log::info('Using Asaas config from database');
        } else {
            // 2. Fallback para configuração do .env
            $config = config('services.asaas');
            $this->apiKey = $config['api_key'] ?? '';
            $baseUrlDefault = $config['base_url'] ?? 'https://api.asaas.com';
            Log::info('Using Asaas config from .env');
        }

        $this->baseUrl = rtrim($baseUrlDefault, '/');
        
        // Normalize verify option: allow 'false'/'true' strings or a path to cacert bundle
        $verifyCfg = config('services.asaas.verify') ?? true;
        
        // In local environment, default to verify=false to avoid SSL issues
        if (app()->environment('local') && $verifyCfg === true) {
            $this->verify = false;
            Log::info('Local environment detected, SSL verification disabled');
        } elseif (is_string($verifyCfg)) {
            $v = strtolower(trim($verifyCfg));
            if (in_array($v, ['false', '0', 'no'], true)) {
                $this->verify = false;
            } elseif (in_array($v, ['true', '1', 'yes'], true)) {
                $this->verify = true;
            } else {
                // treat as path to CA bundle
                $path = $verifyCfg;
                if (file_exists($path)) {
                    $this->verify = $path;
                } else {
                    // missing file: in local allow fallback to disable verify to aid development
                    if (app()->environment('local')) {
                        Log::warning('SSL CA bundle not found, falling back to verify=false for local environment', ['path' => $path]);
                        $this->verify = false;
                    } else {
                        // production: keep default true but log error
                        Log::error('SSL CA bundle configured but not found', ['path' => $path]);
                        $this->verify = true;
                    }
                }
            }
        } else {
            // boolean or other types
            $this->verify = $verifyCfg;
        }
    }

    protected function request(string $method, string $uri, array $payload = []): array
    {
        if (!$this->apiKey) {
            throw new \RuntimeException('Missing ASAAS_API_KEY');
        }

        // Ensure /v3 prefix for endpoints
        // Check if URL already ends with /v3
        $needsPrefix = !preg_match('#/v3$#i', $this->baseUrl);

        // Add /v3/ prefix if not already present
        if ($needsPrefix) {
            $uri = 'v3/' . ltrim($uri, '/');
        }
        $url = $this->baseUrl . '/' . ltrim($uri, '/');

        try {
            // Build the HTTP request with SSL verification control
            $httpClient = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'access_token' => $this->apiKey,
            ]);

            // Apply SSL verification setting
            if ($this->verify === false) {
                $httpClient = $httpClient->withoutVerifying();
                Log::debug('Asaas HTTP request without SSL verification', ['url' => $url, 'method' => $method, 'payload' => $payload]);
            } else {
                Log::debug('Asaas HTTP request with SSL verification', ['url' => $url, 'method' => $method, 'verify' => $this->verify, 'payload' => $payload]);
                $httpClient = $httpClient->withOptions(['verify' => $this->verify]);
            }

            $response = $httpClient->$method($url, $payload);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            // cURL/Guzzle network/SSL errors
            Log::error('Asaas connection error', ['url' => $url, 'error' => $e->getMessage(), 'verify' => $this->verify]);
            return [
                'success' => false,
                'status' => 0,
                'data' => null,
                'error' => 'Connection error: ' . $e->getMessage(),
            ];
        } catch (\Exception $e) {
            Log::error('Asaas unexpected error', ['url' => $url, 'exception' => $e->getMessage()]);
            return [
                'success' => false,
                'status' => 0,
                'data' => null,
                'error' => 'Unexpected error: ' . $e->getMessage(),
            ];
        }

        // If status indicates failure, return structured error
        if ($response->failed()) {
            Log::warning('Asaas API error', [
                'method' => $method,
                'url' => $url,
                'status' => $response->status(),
                'headers' => $response->headers(),
                'body' => $response->body(),
                'json' => $response->json(),
            ]);

            return [
                'success' => false,
                'status' => $response->status(),
                'data' => $response->json(),
                'error' => $response->json('errors') ?? $response->json('error') ?? $response->body() ?? 'API request failed'
            ];
        }

        // Ensure the response is JSON. Some servers may return HTML (login pages)
        $contentType = $response->header('Content-Type', '');
        if (stripos($contentType, 'application/json') === false) {
            $body = $response->body();
            Log::error('Asaas returned non-JSON response', ['url' => $url, 'status' => $response->status(), 'content_type' => $contentType, 'body_snippet' => substr($body, 0, 1000)]);
            return [
                'success' => false,
                'status' => $response->status(),
                'data' => null,
                'error' => 'Non-JSON response from Asaas',
                'raw_body' => substr($body, 0, 4000),
            ];
        }

        return [
            'success' => true,
            'status' => $response->status(),
            'data' => $response->json()
        ];
    }

    /**
     * Create a hosted payment link (payment request) for an invoice amount.
     * Minimal fields; extend later with customer data if needed.
     */
    // public function createPaymentLink(string $customerId, float $value, string $description, ?string $dueDate = null): array
    // {
    //     $payload = [
    //         'customer' => $customerId, // must exist in Asaas (for now passed directly)
    //         'billingType' => 'UNDEFINED', // Hosted payment page (client chooses method)
    //         'value' => $value,
    //         'description' => $description,
    //         'dueDate' => $dueDate, // format YYYY-MM-DD
    //     ];
    //     return $this->request('post', 'v3/payments', $payload);
    // }
    public function createPaymentLink(string $customerId, float $value, string $description, ?string $dueDate = null): array
    {
        $payload = [
            'customer' => $customerId, // must exist in Asaas (for now passed directly)
            'billingType' => 'UNDEFINED', // Hosted payment page (client chooses method)
            'value' => $value,
            'description' => $description,
            'dueDate' => $dueDate, // format YYYY-MM-DD
        ];

        // ANTES: return $this->request('post', 'v3/payments', $payload);
        // DEPOIS:
        return $this->request('post', 'payments', $payload); // ⬅️ Removido 'v3/'
    }

    /**
     * Fetch payment details by Asaas payment id.
     */
    // public function fetchPayment(string $paymentId): array
    // {
    //     return $this->request('get', 'v3/payments/' . $paymentId);
    // }
    public function fetchPayment(string $paymentId): array
    {
        // ANTES: return $this->request('get', 'v3/payments/' . $paymentId);
        // DEPOIS:
        return $this->request('get', 'payments/' . $paymentId); // ⬅️ Removido 'v3/'
    }

    /**
     * Cancel an existing payment in Asaas.
     */
    // public function cancelPayment(string $paymentId): array
    // {
    //     return $this->request('post', 'v3/payments/' . $paymentId . '/cancel');
    // }
    public function cancelPayment(string $paymentId): array
    {
        // ANTES: return $this->request('post', 'v3/payments/' . $paymentId . '/cancel');
        // DEPOIS:
        return $this->request('post', 'payments/' . $paymentId . '/cancel'); // ⬅️ Removido 'v3/'
    }



    /**
     * Generate a static QR Code for a given value using Asaas
     * https://docs.asaas.com/docs/o-que-e-qr-code-estatico
     */
    public function generateStaticQrCode(float $amount, string $cpfCnpj): array
    {
        // Normalize CPF/CNPJ: remove non-digits
        $cpfCnpj = preg_replace('/[^0-9]/', '', $cpfCnpj);
        
        $payload = [
            'addressKey' => $cpfCnpj,
            'value' => $amount,
            'format' => 'ALL',
        ];

        return $this->request('post', 'pix/qrCodes/static', $payload);
    }

    /**
     * Generate a static QR Code with expiration date
     * $expirationDate format: 'Y-m-d H:i:s' (e.g. '2025-12-20 14:30:00')
     */
    public function generateStaticQrCodeWithExpiration(float $amount, string $cpfCnpj, string $expirationDate = null): array
    {
        // Normalize CPF/CNPJ: remove non-digits
        $cpfCnpj = preg_replace('/[^0-9]/', '', $cpfCnpj);
        
        $payload = [
            'addressKey' => $cpfCnpj,
            'value' => $amount,
            'format' => 'ALL',
        ];

        // Add expiration date if provided
        if ($expirationDate) {
            $payload['expirationDate'] = $expirationDate;
        }

        return $this->request('post', 'pix/qrCodes/static', $payload);
    }
}