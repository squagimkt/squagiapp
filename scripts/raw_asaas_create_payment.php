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

$customerId = 'cus_000007208908'; // from previous test
$payload = [
    'customer' => $customerId,
    'billingType' => 'UNDEFINED',
    'value' => 99.90,
    'description' => 'Test payment link',
    'dueDate' => date('Y-m-d', strtotime('+7 days')),
];

$url = $base . '/api/v3/payments';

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