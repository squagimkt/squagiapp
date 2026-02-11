<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Invoice;
use App\Services\MercadopagoClient;

$invoiceHash = '5e949b591c69f81e20f8a2d59f77bf0d';
$invoice = Invoice::where('hash', $invoiceHash)->first();

if (!$invoice) {
    echo "❌ Fatura não encontrada\n";
    exit(1);
}

echo "=== TESTE DE PAGAMENTO PIX ===\n";
echo "Fatura: #{$invoice->number}\n";
echo "Total: R$ " . number_format($invoice->total, 2, ',', '.') . "\n\n";

// Testar criação de pagamento PIX
echo "📡 Criando pagamento PIX via Mercado Pago...\n";

$payload = [
    'transaction_amount' => (float) $invoice->total,
    'description' => 'Fatura #' . $invoice->hash,
    'payment_method_id' => 'pix',
    'payer' => [
        'email' => 'customer@example.com',
        'first_name' => 'Customer',
        'last_name' => 'Payment',
        'identification' => [
            'type' => 'CPF',
            'number' => '00000000000',
        ],
    ],
    'external_reference' => $invoice->hash,
    'notification_url' => config('app.url') . '/webhooks/mercadopago',
];

$config = \App\Models\PaymentMethodsConfig::where('provider', 'mercadopago')->first();
$apiKey = $config->api_key;

echo "\nPayload:\n";
echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

echo "📤 Enviando POST para /v1/payments...\n";

$response = \Illuminate\Support\Facades\Http::withHeaders([
    'Authorization' => 'Bearer ' . $apiKey,
    'Content-Type' => 'application/json',
    'Accept' => 'application/json',
    'X-Idempotency-Key' => $invoice->hash,
])->withOptions(['verify' => false])->post('https://api.mercadopago.com/v1/payments', $payload);

echo "\n📊 RESPOSTA:\n";
echo "Status: " . $response->status() . "\n";

if ($response->failed()) {
    echo "❌ Erro:\n";
    $error = $response->json();
    echo json_encode($error, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
} else {
    echo "✓ Sucesso!\n";
    $data = $response->json();
    echo "  ID: " . ($data['id'] ?? 'N/A') . "\n";
    echo "  Status: " . ($data['status'] ?? 'N/A') . "\n";
    if (isset($data['point_of_interaction']['transaction_data'])) {
        $txData = $data['point_of_interaction']['transaction_data'];
        echo "  QR Code: " . (isset($txData['qr_code']) ? 'SIM' : 'NÃO') . "\n";
        echo "  QR Code Base64: " . (isset($txData['qr_code_base64']) ? 'SIM (length: ' . strlen($txData['qr_code_base64']) . ')' : 'NÃO') . "\n";
    }
}

