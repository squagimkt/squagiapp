<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Invoice;
use App\Models\Estimate;

echo "=== TESTE DE REENVIO DE WEBHOOKS ===\n\n";

// 1. Testar reenvio de fatura
$invoice = Invoice::first();
if ($invoice) {
    echo "✅ Testando reenvio de webhook de fatura #{$invoice->id}...\n";
    try {
        $invoice->load('items');
        event(new \App\Events\Webhooks\InvoiceCreated($invoice));
        echo "   ✓ Evento disparado com sucesso\n\n";
    } catch (\Exception $e) {
        echo "   ✗ Erro: " . $e->getMessage() . "\n\n";
    }
} else {
    echo "❌ Nenhuma fatura encontrada\n\n";
}

// 2. Testar reenvio de orçamento
$estimate = Estimate::first();
if ($estimate) {
    echo "✅ Testando reenvio de webhook de orçamento #{$estimate->id}...\n";
    try {
        $estimate->load('estimateItems');
        event(new \App\Events\Webhooks\EstimateCreated($estimate));
        echo "   ✓ Evento disparado com sucesso\n\n";
    } catch (\Exception $e) {
        echo "   ✗ Erro: " . $e->getMessage() . "\n\n";
    }
} else {
    echo "❌ Nenhum orçamento encontrado\n\n";
}

// 3. Verificar logs
echo "=== WEBHOOKS CRIADOS ===\n\n";
$logs = \App\Models\WebhookLog::latest()->limit(5)->get();
foreach ($logs as $log) {
    echo "#{$log->id} - {$log->event} ({$log->status}) - {$log->created_at}\n";
}

if ($logs->isEmpty()) {
    echo "Nenhum log encontrado - pode não haver webhook configurado\n";
}

echo "\n✅ Teste concluído!\n";
