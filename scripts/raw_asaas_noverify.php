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

$email = 'test-customer@example.com';
$url = $base . '/api/v3/customers?email=' . urlencode($email);

echo "Requesting GET (verify=false) {$url}\n";

try {
    $res = Http::withOptions(['verify' => false])->withHeaders([
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
        'access_token' => $key,
    ])->get($url);
    echo "Status: " . $res->status() . "\n";
    echo "Headers:\n"; print_r($res->headers());
    echo "Body:\n"; echo $res->body() . "\n";
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
}
