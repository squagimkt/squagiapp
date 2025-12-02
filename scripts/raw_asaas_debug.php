<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use GuzzleHttp\Client;
use Illuminate\Support\Env;

$base = env('ASAAS_BASE_URL', 'https://sandbox.asaas.com');
$key = env('ASAAS_API_KEY');
if (!$key) {
    echo "ASAAS_API_KEY not set in .env\n";
    exit(1);
}

$client = new Client(['base_uri' => $base, 'verify' => false, 'http_errors' => false]);

$email = 'test-company@example.com';

echo "GET /v3/customers?email={$email}\n";
$res = $client->request('GET', '/v3/customers', [
    'headers' => [
        'Accept' => 'application/json',
        'access_token' => $key,
    ],
    'query' => ['email' => $email],
]);

echo "Status: " . $res->getStatusCode() . "\n";
echo "Headers:\n";
foreach ($res->getHeaders() as $k => $v) {
    echo "  $k: " . implode(', ', $v) . "\n";
}
echo "Body:\n";
echo $res->getBody() . "\n\n";

// Try creating a customer
$payload = [
    'name' => 'Debug Cliente',
    'email' => 'cliente-asaas-debug@example.com',
    'cpfCnpj' => '12345678909',
    'mobilePhone' => '5511999999999',
];

echo "POST /v3/customers\n";
$res2 = $client->request('POST', '/v3/customers', [
    'headers' => [
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
        'access_token' => $key,
    ],
    'json' => $payload,
]);

echo "Status: " . $res2->getStatusCode() . "\n";
echo "Body:\n";
echo $res2->getBody() . "\n";

// Done
echo "Finished debug script.\n";
