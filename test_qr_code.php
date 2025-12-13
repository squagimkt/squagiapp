<?php
require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';

// Setup config
config(['services.asaas' => [
    'api_key' => env('ASAAS_API_KEY'),
    'base_url' => env('ASAAS_BASE_URL', 'https://api.asaas.com'),
    'verify' => env('ASAAS_VERIFY_SSL', true),
]]);

$client = new \App\Services\AsaasClient();

// Test with a sample CNPJ and amount
$testCNPJ = '34028316000152'; // Example CNPJ
$testAmount = 100.00;

echo "Testing QR Code generation with:\n";
echo "  CNPJ: $testCNPJ\n";
echo "  Amount: R$ $testAmount\n\n";

$result = $client->generateStaticQrCode($testAmount, $testCNPJ);

echo "API Response:\n";
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
echo "\n\n";

if ($result['success']) {
    echo "✅ QR Code generated successfully!\n";
    if (!empty($result['data']['qrCode'])) {
        echo "   QR Code payload: " . substr($result['data']['qrCode'], 0, 50) . "...\n";
    }
    if (!empty($result['data']['url'])) {
        echo "   Image URL: " . substr($result['data']['url'], 0, 100) . "...\n";
    }
} else {
    echo "❌ Failed to generate QR Code\n";
    echo "   Error: " . ($result['error'] ?? 'Unknown error') . "\n";
}
