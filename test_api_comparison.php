<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Invoice;

$invoiceHash = '5e949b591c69f81e20f8a2d59f77bf0d';
$invoice = Invoice::where('hash', $invoiceHash)->first();

if (!$invoice) {
    echo "❌ Fatura não encontrada\n";
    exit(1);
}

echo "=== TESTE: Orders API vs Payments API ===\n";
echo "Fatura: #{$invoice->number}\n";
echo "Total: R$ " . number_format($invoice->total, 2, ',', '.') . "\n\n";

$config = \App\Models\PaymentMethodsConfig::where('provider', 'mercadopago')->first();
$apiKey = $config->api_key;

// ===== TESTE 1: Orders API (RECOMENDADO) =====
echo "📡 TESTE 1: Usando /v1/orders (Orders API)\n";
echo "─────────────────────────────────────────\n";

$payload1 = [
    'type' => 'qr',
    'external_reference' => $invoice->hash,
    'total_amount' => (float) $invoice->total,
    'title' => 'Fatura #' . $invoice->number,
    'description' => 'Pagamento de Fatura',
    'notification_url' => config('app.url') . '/webhooks/mercadopago',
];

$response1 = \Illuminate\Support\Facades\Http::withHeaders([
    'Authorization' => 'Bearer ' . $apiKey,
    'Content-Type' => 'application/json',
    'Accept' => 'application/json',
    'X-Idempotency-Key' => uniqid(),
])->withOptions(['verify' => false])->post('https://api.mercadopago.com/v1/orders', $payload1);

echo "Status: " . $response1->status() . "\n";

if ($response1->status() === 201) {
    echo "✓ SUCESSO!\n";
    $data = $response1->json();
    echo "  Order ID: " . ($data['id'] ?? 'N/A') . "\n";
    if (isset($data['qr_code'])) {
        echo "  QR Code: EXISTS ✓\n";
        echo "  QR Code Length: " . strlen($data['qr_code']) . "\n";
    }
} else {
    echo "❌ FALHOU\n";
    $error = $response1->json();
    echo json_encode($error, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
}

echo "\n\n";

// ===== TESTE 2: Payments API (ATUAL - COM DADOS REAIS) =====
echo "📡 TESTE 2: Usando /v1/payments (Payments API - Com dados válidos)\n";
echo "─────────────────────────────────────────────────────────────────\n";

$payload2 = [
    'transaction_amount' => (float) $invoice->total,
    'description' => 'Fatura #' . $invoice->number,
    'payment_method_id' => 'pix',
    'payer' => [
        'email' => 'customer@example.com',
        'first_name' => 'Cliente',
        'last_name' => 'Teste',
    ],
    'external_reference' => $invoice->hash,
    'notification_url' => config('app.url') . '/webhooks/mercadopago',
];

echo "Payload (sem CPF inválido):\n";
echo json_encode($payload2, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

$response2 = \Illuminate\Support\Facades\Http::withHeaders([
    'Authorization' => 'Bearer ' . $apiKey,
    'Content-Type' => 'application/json',
    'Accept' => 'application/json',
    'X-Idempotency-Key' => $invoice->hash,
])->withOptions(['verify' => false])->post('https://api.mercadopago.com/v1/payments', $payload2);

echo "Status: " . $response2->status() . "\n";

if ($response2->status() === 201) {
    echo "✓ SUCESSO!\n";
    $data = $response2->json();
    echo "  Payment ID: " . ($data['id'] ?? 'N/A') . "\n";
    if (isset($data['point_of_interaction']['transaction_data']['qr_code'])) {
        echo "  QR Code: EXISTS ✓\n";
    }
} else {
    echo "❌ FALHOU\n";
    $error = $response2->json();
    echo json_encode($error, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
}
