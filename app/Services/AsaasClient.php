<?php

namespace App\Services;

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
        $config = config('services.asaas');
        $this->apiKey = $config['api_key'] ?? '';
        $this->baseUrl = rtrim($config['base_url'] ?? 'https://api.asaas.com', '/');
        // Normalize verify option: allow 'false'/'true' strings or a path to cacert bundle
        $verifyCfg = $config['verify'] ?? true;
        if (is_string($verifyCfg)) {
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

        // Ensure /api prefix for v3 endpoints (sandbox requirement)
        // $uri = preg_replace('#^v3/#', 'api/v3/', $uri);
        // CORREÇÃO: Garante que o prefixo /api/v3 esteja no URI
        // Verifica se a URL base já termina em /v3 ou /api/v3
        $needsPrefix = !preg_match('#/v3$|/api/v3$#i', $this->baseUrl);

        // Se a URL base for só o domínio (https://sandbox.asaas.com), adicionamos o /api/v3/
        if ($needsPrefix) {
            $uri = 'api/v3/' . ltrim($uri, '/');
        }
        $url = $this->baseUrl . '/' . ltrim($uri, '/');

        try {
            $response = Http::withOptions([
                'verify' => $this->verify,
            ])->withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'access_token' => $this->apiKey,
            ])->$method($url, $payload);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            // cURL/Guzzle network/SSL errors
            Log::error('Asaas connection error', ['url' => $url, 'exception' => $e->getMessage()]);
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
                'body' => $response->json(),
            ]);

            return [
                'success' => false,
                'status' => $response->status(),
                'data' => $response->json(),
                'error' => $response->json('errors') ?? $response->json('error') ?? 'API request failed'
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
     * Try to find a customer by CPF/CNPJ in Asaas.
     */
    public function findCustomerByDocument(string $document): array
    {
        // Normalize document (remove non-digits)
        $document = preg_replace('/[^0-9]/', '', $document);
        return $this->request('get', 'v3/customers?cpfCnpj=' . urlencode($document));
    }

    /**
     * Try to find a customer by email in Asaas.
     */
    public function findCustomerByEmail(string $email): array
    {
        return $this->request('get', 'v3/customers?email=' . urlencode($email));
    }

    /**
     * Create a customer in Asaas.
     * $data: name, email, cpfCnpj, phone, mobilePhone
     */
    public function createCustomer(array $data): array
    {
        // Build payload mapping to Asaas API fields. Accepts a variety of company fields.
        $payload = [
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? null,
        ];

        // include document only when present
        if (!empty($data['document'])) {
            $payload['cpfCnpj'] = preg_replace('/[^0-9]/', '', $data['document']);
        }

        // prefer mobilePhone but include phone if available
        // normalize phone numbers for Asaas: remove non-digits and add country code 55 if missing
        $phone = null;
        if (!empty($data['mobilePhone'])) {
            $phone = $data['mobilePhone'];
        } elseif (!empty($data['phone'])) {
            $phone = $data['phone'];
        }
        if (!empty($phone)) {
            $normalized = preg_replace('/[^0-9]/', '', $phone);
            // if length looks like local (8-11), prepend country code 55
            if (strlen($normalized) >= 8 && strlen($normalized) <= 11) {
                // avoid duplicating 55
                if (substr($normalized, 0, 2) !== '55') {
                    $normalized = '55' . $normalized;
                }
            }
            $payload['mobilePhone'] = $normalized;
        }

        // Address / location fields (optional)
        if (!empty($data['address'])) {
            $payload['address'] = $data['address'];
        }
        if (!empty($data['addressNumber'])) {
            $payload['addressNumber'] = $data['addressNumber'];
        }
        if (!empty($data['complement'])) {
            $payload['complement'] = $data['complement'];
        }
        if (!empty($data['province'])) {
            $payload['province'] = $data['province'];
        }
        if (!empty($data['postalCode'])) {
            $payload['postalCode'] = preg_replace('/[^0-9]/', '', $data['postalCode']);
        }
        if (!empty($data['city'])) {
            $payload['city'] = $data['city'];
        }
        if (!empty($data['state'])) {
            $payload['state'] = $data['state'];
        }
        if (!empty($data['country'])) {
            $payload['country'] = $data['country'];
        }

        if (!empty($data['additionalEmails'])) {
            // Asaas accepts comma-separated additional emails
            $payload['additionalEmails'] = $data['additionalEmails'];
        }

        if (!empty($data['externalReference'])) {
            $payload['externalReference'] = $data['externalReference'];
        }

        // remove nulls and empty strings
        $payload = array_filter($payload, function ($v) {
            return $v !== null && $v !== '';
        });

        // return $this->request('post', 'v3/customers', $payload);
        return $this->request('post', 'customers', $payload);
    }

    /**
     * Update an existing customer in Asaas by id.
     */
    public function updateCustomer(string $customerId, array $data): array
    {
        // sanitize document if present
        if (!empty($data['document'])) {
            $data['cpfCnpj'] = preg_replace('/[^0-9]/', '', $data['document']);
            unset($data['document']);
        }

        // Build payload similar to createCustomer
        $payload = [];
        if (!empty($data['name'])) $payload['name'] = $data['name'];
        if (!empty($data['email'])) $payload['email'] = $data['email'];
        if (!empty($data['cpfCnpj'])) $payload['cpfCnpj'] = $data['cpfCnpj'];
        if (!empty($data['mobilePhone'])) $payload['mobilePhone'] = preg_replace('/[^0-9]/', '', $data['mobilePhone']);
        if (!empty($data['phone'])) $payload['phone'] = preg_replace('/[^0-9]/', '', $data['phone']);
        if (!empty($data['address'])) $payload['address'] = $data['address'];
        if (!empty($data['addressNumber'])) $payload['addressNumber'] = $data['addressNumber'];
        if (!empty($data['complement'])) $payload['complement'] = $data['complement'];
        if (!empty($data['province'])) $payload['province'] = $data['province'];
        if (!empty($data['postalCode'])) $payload['postalCode'] = preg_replace('/[^0-9]/', '', $data['postalCode']);
        if (!empty($data['city'])) $payload['city'] = $data['city'];
        if (!empty($data['state'])) $payload['state'] = $data['state'];
        if (!empty($data['country'])) $payload['country'] = $data['country'];
        if (!empty($data['additionalEmails'])) $payload['additionalEmails'] = $data['additionalEmails'];
        if (!empty($data['externalReference'])) $payload['externalReference'] = $data['externalReference'];

        if (empty($payload)) {
            return ['success' => false, 'status' => 0, 'data' => null, 'error' => 'No data to update'];
        }

        return $this->request('put', 'v3/customers/' . $customerId, $payload);
    }

    /**
     * Get a customer by id from Asaas (public wrapper).
     */
    public function getCustomerById(string $customerId): array
    {
        return $this->request('get', 'v3/customers/' . $customerId);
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