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
$verify = $config['verify'] ?? true;

echo "Asaas base: {$base}\n";
echo "Asaas key (first 10 chars): " . substr($key,0,10) . "\n";
echo "Verify: "; var_export($verify); echo "\n";

$email = 'test-company@example.com';
$url = $base . '/v3/customers?email=' . urlencode($email);

echo "Requesting GET {$url}\n";

$opts = ['verify' => $verify];
try {
    $res = Http::withOptions($opts)->withHeaders([
        'Accept' => 'application/json',
        'access_token' => $key,
    ])->get($url);
    echo "Status: " . $res->status() . "\n";
    echo "Headers:\n"; print_r($res->headers());
    echo "Body:\n"; echo $res->body() . "\n";
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
}
