<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Http;

$orderId = '145897020596'; // Substitua pelo Order ID desejado

$config = \App\Models\PaymentMethodsConfig::where('provider', 'mercadopago')->first();
$apiKey = $config->api_key;

echo "=== CONSULTA STATUS PAGAMENTO PIX ===\n";
echo "Order ID: $orderId\n";

$response = Http::withHeaders([
    'Authorization' => 'Bearer ' . $apiKey,
    'Content-Type' => 'application/json',
    'Accept' => 'application/json',
])->withOptions(['verify' => false])->get('https://api.mercadopago.com/v1/payments/' . $orderId);

if ($response->failed()) {
    echo "❌ Erro:\n";
    $error = $response->json();
    echo json_encode($error, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
} else {
    echo "✓ Sucesso!\n";
    $data = $response->json();
    echo "  Status: " . ($data['status'] ?? 'N/A') . "\n";
    echo "  Valor: R$ " . ($data['transaction_amount'] ?? 'N/A') . "\n";
    echo "  QR Code: " . ($data['point_of_interaction']['transaction_data']['qr_code'] ?? 'N/A') . "\n";
}
