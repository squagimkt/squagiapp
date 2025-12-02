<?php

/**
 * Script para testar o webhook Asaas
 * 
 * Uso:
 * php scripts/test_asaas_webhook.php payment_received
 * php scripts/test_asaas_webhook.php payment_confirmed
 * php scripts/test_asaas_webhook.php payment_overdue
 */

require_once __DIR__ . '/../vendor/autoload.php';

// Bootstrap Laravel
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Invoice;
use App\Models\Asaas;
use App\Models\Company;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

echo "╔════════════════════════════════════════════════════════╗\n";
echo "║          Asaas Webhook Test Script                     ║\n";
echo "╚════════════════════════════════════════════════════════╝\n\n";

// Get test type from argument
$testType = $argv[1] ?? 'payment_received';

echo "[1/5] 🔍 Buscando fatura de teste...\n\n";

// Find an invoice with Asaas link
$invoice = Invoice::join('asaas', 'asaas.invoice_id', '=', 'invoices.id')
    ->select('invoices.*')
    ->latest('asaas.created_at')
    ->first();

if (!$invoice) {
    echo "❌ Nenhuma fatura com link Asaas encontrada!\n";
    echo "   Crie uma fatura e gere um link de pagamento primeiro.\n";
    exit(1);
}

$asaas = $invoice->asaas;
if (!$asaas) {
    echo "❌ Registro Asaas não encontrado para a fatura!\n";
    exit(1);
}

echo "✓ Fatura encontrada:\n";
echo "  ID: {$invoice->id}\n";
echo "  Total: R$ " . number_format($invoice->total, 2, ',', '.') . "\n";
echo "  Status: {$invoice->status}\n";
echo "  Asaas Payment ID: {$asaas->asaas_payment_id}\n\n";

echo "[2/5] 📝 Preparando payload do webhook...\n\n";

// Prepare webhook payload based on test type
$paymentStatus = match ($testType) {
    'payment_confirmed' => 'CONFIRMED',
    'payment_overdue' => 'OVERDUE',
    'payment_refunded' => 'REFUNDED',
    'payment_received' => 'RECEIVED',
    'payment_cancelled' => 'CANCELLED',
    default => 'RECEIVED'
};

$payload = [
    'event' => 'payment_status_changed',
    'id' => 'evt_test_' . time(),
    'payment' => [
        'id' => $asaas->asaas_payment_id,
        'status' => $paymentStatus,
        'value' => $invoice->total,
        'description' => 'Fatura #' . $invoice->id,
        'invoiceUrl' => $asaas->asaas_invoice_url,
        'dueDate' => $invoice->duedate?->format('Y-m-d'),
        'originalValue' => $invoice->total,
        'interestValue' => 0,
        'discountValue' => 0,
    ]
];

echo "Status: {$paymentStatus}\n";
echo "Valor: R$ " . number_format($payload['payment']['value'], 2, ',', '.') . "\n\n";

echo "[3/5] 🔐 Gerando assinatura HMAC-SHA256...\n\n";

$secret = config('services.asaas.webhook_secret');
if (!$secret) {
    echo "⚠️  Aviso: ASAAS_WEBHOOK_SECRET não configurado!\n";
    echo "   O webhook será aceito sem validação (modo desenvolvimento)\n";
    $secret = 'dev_secret';
}

$raw = json_encode($payload);
$signature = hash_hmac('sha256', $raw, $secret);

echo "✓ Assinatura gerada:\n";
echo "  " . substr($signature, 0, 32) . "...\n\n";

echo "[4/5] 📤 Enviando webhook para o servidor...\n\n";

$url = config('app.url') . '/webhooks/asaas';
echo "URL: {$url}\n";
echo "Método: POST\n";
echo "Headers:\n";
echo "  X-Asaas-Webhook-Secret: " . substr($secret, 0, 10) . "...\n\n";

try {
    $response = Http::withHeaders([
        'X-Asaas-Webhook-Secret' => $secret,
    ])->post($url, $payload);

    echo "[5/5] ✅ Resposta recebida\n\n";
    echo "Status: " . $response->status() . "\n";
    echo "Body:\n";
    
    $body = $response->json();
    echo json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

    if ($response->status() === 200 && isset($body['success']) && $body['success']) {
        echo "╔════════════════════════════════════════════════════════╗\n";
        echo "║ ✓ WEBHOOK PROCESSADO COM SUCESSO!                     ║\n";
        echo "╚════════════════════════════════════════════════════════╝\n\n";

        // Show updated information
        $invoice->refresh();
        $asaas->refresh();

        echo "Status atualizado:\n";
        echo "  Asaas Status: {$asaas->status}\n";
        echo "  Invoice Status: {$invoice->status}\n";
        echo "  Balance: R$ " . number_format($invoice->balance_amount, 2, ',', '.') . "\n\n";

        // Check if payment was recorded
        if ($paymentStatus === 'RECEIVED' || $paymentStatus === 'CONFIRMED' || 
            $paymentStatus === 'RECEIVED_PIX' || $paymentStatus === 'RECEIVED_IN_CASH') {
            
            $payment = $invoice->payments()->latest()->first();
            if ($payment) {
                echo "✓ Pagamento registrado:\n";
                echo "  Valor: R$ " . number_format($payment->value, 2, ',', '.') . "\n";
                echo "  Método: {$payment->paymentmode}\n";
                echo "  Data: " . $payment->created_at->format('d/m/Y H:i:s') . "\n";
            }
        }

    } else {
        echo "╔════════════════════════════════════════════════════════╗\n";
        echo "║ ❌ ERRO AO PROCESSAR WEBHOOK                          ║\n";
        echo "╚════════════════════════════════════════════════════════╝\n\n";
        exit(1);
    }

} catch (\Exception $e) {
    echo "❌ Erro ao enviar webhook:\n";
    echo "   " . $e->getMessage() . "\n\n";
    exit(1);
}
