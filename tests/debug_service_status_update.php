<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Invoice;
use App\Models\Service;
use Illuminate\Support\Facades\Log;

echo "🔍 Debug: Investigando por que o listener não está funcionando\n";
echo "================================================================\n\n";

// Pegar a última fatura criada COM SERVIÇO VINCULADO
$invoice = Invoice::with('service')
    ->where('type', '50/50')
    ->whereNotNull('service_id')
    ->latest()
    ->first();

if (!$invoice) {
    echo "❌ Nenhuma fatura 50/50 com serviço vinculado encontrada\n";
    echo "\n🔍 Buscando qualquer fatura 50/50...\n";
    $invoice = Invoice::with('service')->where('type', '50/50')->latest()->first();
    if ($invoice) {
        echo "   Encontrada fatura #{$invoice->id}, mas sem serviço vinculado (service_id é NULL)\n";
    }
    exit(1);
}

echo "📋 Fatura encontrada:\n";
echo "   ID: {$invoice->id}\n";
echo "   Número: {$invoice->invoice_number}\n";
echo "   Tipo: {$invoice->type}\n";
echo "   Status: {$invoice->status}\n";
echo "   Service ID: {$invoice->service_id}\n";
echo "   Parent Invoice ID: {$invoice->parent_invoice_id}\n";
echo "   Total: " . number_format($invoice->total, 2, ',', '.') . "\n\n";

// Verificar pagamentos
echo "💳 Pagamentos registrados:\n";
$payments = $invoice->payments()->get();
echo "   Total de pagamentos: " . $payments->count() . "\n";
foreach ($payments as $payment) {
    echo "   - ID: {$payment->id}, Valor: R$ " . number_format($payment->value, 2, ',', '.') . ", Data: {$payment->daterecorded}\n";
}
echo "\n";

// Verificar se o serviço existe
if ($invoice->service_id) {
    $service = Service::find($invoice->service_id);
    if ($service) {
        echo "🔧 Serviço vinculado:\n";
        echo "   ID: {$service->id}\n";
        echo "   Tipo: {$service->type}\n";
        echo "   Status: {$service->status}\n";
        echo "   Logo Details: " . ($service->logoDetails ? "Sim (Status: {$service->logoDetails->status})" : "Não") . "\n\n";
    } else {
        echo "❌ Serviço não encontrado (ID: {$invoice->service_id})\n\n";
    }
} else {
    echo "❌ Fatura não tem serviço vinculado\n\n";
}

// Verificar se a fatura deveria estar paga
echo "✅ Análise da situação:\n";
$totalPaid = $payments->sum('value');
$remaining = $invoice->total - $totalPaid;

echo "   Total da fatura: R$ " . number_format($invoice->total, 2, ',', '.') . "\n";
echo "   Total pago: R$ " . number_format($totalPaid, 2, ',', '.') . "\n";
echo "   Saldo devedor: R$ " . number_format($remaining, 2, ',', '.') . "\n";

if ($remaining <= 0) {
    echo "   Status esperado: PAID ✓\n";
    if ($invoice->status === 'paid') {
        echo "   Status atual: PAID ✓\n";
    } else {
        echo "   Status atual: {$invoice->status} ❌ (deveria ser PAID)\n";
    }
} else {
    echo "   Status esperado: PENDING\n";
    echo "   Status atual: {$invoice->status}\n";
}

echo "\n📊 Checklist:\n";
echo "   ✓ Fatura é tipo 50/50? " . ($invoice->type === '50/50' ? "SIM" : "NÃO") . "\n";
echo "   ✓ Fatura é mestre (não filha)? " . ($invoice->parent_invoice_id === null ? "SIM" : "NÃO") . "\n";
echo "   ✓ Fatura tem service_id? " . ($invoice->service_id ? "SIM ({$invoice->service_id})" : "NÃO") . "\n";
echo "   ✓ Serviço existe? " . (isset($service) && $service ? "SIM" : "NÃO") . "\n";
echo "   ✓ Fatura está PAID? " . ($invoice->status === 'paid' ? "SIM" : "NÃO") . "\n";

if ($invoice->type === '50/50' && $invoice->parent_invoice_id === null && $invoice->service_id && $invoice->status === 'paid') {
    echo "\n🎯 TODAS AS CONDIÇÕES PARA O LISTENER EXECUTAR ESTÃO PRESENTES\n";
    echo "   MAS O STATUS DO SERVIÇO NÃO FOI ATUALIZADO!\n";
    echo "   Isso indica que o evento InvoicePaid pode não estar sendo disparado.\n";
} else {
    echo "\n⚠️  NÃO TODAS AS CONDIÇÕES ESTÃO PRESENTES\n";
    echo "   O listener NÃO deveria ter executado.\n";
}

echo "\n📝 Últimas entradas de log:\n";
try {
    $logFile = storage_path('logs/laravel.log');
    if (file_exists($logFile)) {
        $lines = array_reverse(explode("\n", file_get_contents($logFile)));
        $count = 0;
        foreach ($lines as $line) {
            if (!empty(trim($line))) {
                echo "   {$line}\n";
                $count++;
                if ($count >= 5) break;
            }
        }
    }
} catch (\Exception $e) {
    echo "   Erro ao ler log: {$e->getMessage()}\n";
}
