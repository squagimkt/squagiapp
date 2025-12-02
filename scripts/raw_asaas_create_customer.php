<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Config;

$config = Config::get('services.asaas');
$base = rtrim($config['base_url'] ?? 'https://sandbox.asaas.com', '/');
$key = $config['api_key'] ?? '';

$payload = [
    'name' => 'Test Customer',
    'email' => 'test-customer@example.com',
    'cpfCnpj' => '12345678909',
    'mobilePhone' => '11999998888',
];

$url = $base . '/api/v3/customers';

echo "Requesting POST (verify=false) {$url}\n";
echo "Payload: " . json_encode($payload, JSON_PRETTY_PRINT) . "\n";

try {
    $res = Http::withOptions(['verify' => false])->withHeaders([
        'Content-Type' => 'application/json',
        'Accept' => 'application/json',
        'access_token' => $key,
    ])->post($url, $payload);
    echo "Status: " . $res->status() . "\n";
    echo "Headers:\n"; print_r($res->headers());
    echo "Body:\n"; echo $res->json() ? json_encode($res->json(), JSON_PRETTY_PRINT) : $res->body() . "\n";
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
}