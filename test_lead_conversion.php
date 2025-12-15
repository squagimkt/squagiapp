<?php

// Script para testar conversão de Lead para Cliente ao registrar pagamento
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Invoice;
use App\Models\Lead;
use App\Models\InvoicePayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// Encontrar uma fatura vinculada a um lead que não tem company_id
$invoice = Invoice::whereNotNull('lead_id')
    ->whereNull('company_id')
    ->first();

if (!$invoice) {
    echo "❌ Nenhuma fatura encontrada vinculada a um lead sem company_id\n";
    exit(1);
}

echo "\n═══════════════════════════════════════════════════════════════════\n";
echo "🔍 TESTANDO CONVERSÃO DE LEAD EM CLIENTE AO REGISTRAR PAGAMENTO\n";
echo "═══════════════════════════════════════════════════════════════════\n\n";

echo "📋 Fatura: #{$invoice->id}\n";
echo "   Total: R$ " . number_format($invoice->total, 2, ',', '.') . "\n";
echo "   Lead ID: {$invoice->lead_id}\n";
echo "   Company ID: " . ($invoice->company_id ? $invoice->company_id : 'NULL') . "\n";

$lead = $invoice->lead;
if (!$lead) {
    echo "\n❌ Lead não encontrado!\n";
    exit(1);
}

echo "\n👤 Lead: #{$lead->id}\n";
echo "   Nome: {$lead->first_name}\n";
echo "   Email: {$lead->email}\n";
echo "   Whatsapp: {$lead->whatsapp}\n";
echo "   User ID: " . ($lead->user_id ? $lead->user_id : 'NULL') . "\n";
echo "   Company ID: " . ($lead->company_id ? $lead->company_id : 'NULL') . "\n";

// Registrar pagamento completo
echo "\n💳 Registrando pagamento de R$ " . number_format($invoice->total, 2, ',', '.') . "...\n";

try {
    $payment = InvoicePayment::create([
        'invoice_id' => $invoice->id,
        'value' => $invoice->total,
        'paymentmethod' => 'test',
        'date' => now(),
        'daterecorded' => now(),
    ]);

    echo "✅ Pagamento registrado: #{$payment->id}\n";

    // Atualizar status da fatura
    $service = app(\App\Services\InvoiceService::class);
    $service->updateInvoiceStatus($invoice);

    echo "✅ Status da fatura atualizado\n";

    // Recarregar lead e verificar conversão
    $lead->refresh();
    $invoice->refresh();

    echo "\n🔄 VERIFICANDO CONVERSÃO:\n";
    echo "   Lead User ID: " . ($lead->user_id ? $lead->user_id : 'NULL') . "\n";
    echo "   Lead Company ID: " . ($lead->company_id ? $lead->company_id : 'NULL') . "\n";
    echo "   Lead Full Data Filled: " . ($lead->full_data_filled ? 'true' : 'false') . "\n";
    echo "   Invoice Status: {$invoice->status}\n";
    echo "   Invoice Company ID: " . ($invoice->company_id ? $invoice->company_id : 'NULL') . "\n";

    if ($lead->user_id && $lead->company_id) {
        echo "\n✅ SUCESSO! Lead foi convertido em Cliente\n";
        echo "   Novo User ID: {$lead->user_id}\n";
        echo "   Nova Company ID: {$lead->company_id}\n";
    } else {
        echo "\n❌ FALHA! Lead NÃO foi convertido\n";
        echo "   Verifique os logs em: storage/logs/laravel.log\n";
    }

} catch (\Exception $e) {
    echo "\n❌ Erro: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}

echo "\n═══════════════════════════════════════════════════════════════════\n\n";
