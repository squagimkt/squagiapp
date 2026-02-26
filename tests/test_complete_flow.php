<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Invoice;
use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\Company;

echo "🧪 Teste Completo: Criar Fatura 50/50 com Serviço e Pagamento\n";
echo "=============================================================\n\n";

$company = Company::first();
if (!$company) {
    echo "❌ Nenhuma empresa encontrada\n";
    exit(1);
}

echo "📋 PASSO 1: Criar Serviço com Status 'waiting_payment'\n";
$service = Service::create([
    'company_id' => $company->id,
    'type' => 'logo',
    'status' => 'waiting_payment',
    'user_id' => 1,
]);
echo "✓ Serviço criado (ID: {$service->id}, Status: {$service->status})\n";

$serviceLogo = ServiceLogo::create([
    'service_id' => $service->id,
    'type' => 'development',
    'status' => 'waiting_payment',
]);
echo "✓ ServiceLogo criado (Status: {$serviceLogo->status})\n";

echo "\n📋 PASSO 2: Criar Fatura 50/50 Vinculando o Serviço\n";
$invoice = Invoice::create([
    'company_id' => $company->id,
    'type' => '50/50',
    'service_id' => $service->id,  // ← VÍNCULO do lado da fatura
    'date' => now()->format('Y-m-d'),
    'duedate' => now()->addDays(7)->format('Y-m-d'),
    'hash' => bin2hex(random_bytes(16)),
    'subtotal' => 1000,
    'total' => 1000,
    'addedfrom' => 1,
]);

// Vincular do lado do serviço também
$service->update(['invoice_id' => $invoice->id]);  // ← VÍNCULO do lado do serviço

echo "✓ Fatura 50/50 criada (ID: {$invoice->id})\n";
echo "  - Fatura.service_id = {$invoice->service_id} ✓\n";
echo "  - Serviço.invoice_id = {$service->invoice_id} ✓\n";

echo "\n📋 PASSO 3: Registrar Pagamento da Fatura\n";
$payment = \App\Models\InvoicePayment::create([
    'invoice_id' => $invoice->id,
    'value' => $invoice->total,
    'paymentmethod' => 'manual',
    'date' => now(),
    'daterecorded' => now(),
    'note' => 'Pagamento manual teste',
]);
echo "✓ Pagamento registrado (ID: {$payment->id})\n";

echo "\n📋 PASSO 4: Verificar Atualização de Status\n";
$invoice->refresh();
$service->refresh();
$serviceLogo->refresh();

echo "Status da Fatura: {$invoice->status}\n";
echo "Status do Serviço: {$service->status}\n";
echo "Status do ServiceLogo: {$serviceLogo->status}\n";

echo "\n🎯 RESULTADO:\n";
if ($invoice->status === 'paid') {
    echo "✓ Fatura: paid ✓\n";
} else {
    echo "❌ Fatura: {$invoice->status} (esperado: paid)\n";
}

if ($service->status === 'pending') {
    echo "✓ Serviço: pending ✓\n";
} else {
    echo "❌ Serviço: {$service->status} (esperado: pending)\n";
}

if ($serviceLogo->status === 'pending') {
    echo "✓ ServiceLogo: pending ✓\n";
} else {
    echo "❌ ServiceLogo: {$serviceLogo->status} (esperado: pending)\n";
}

if ($invoice->status === 'paid' && $service->status === 'pending' && $serviceLogo->status === 'pending') {
    echo "\n🎉 TESTE COMPLETO PASSOU!\n";
    echo "   Fluxo completo funcionando corretamente:\n";
    echo "   1. ✓ Serviço criado com status waiting_payment\n";
    echo "   2. ✓ Fatura 50/50 vinculada ao serviço\n";
    echo "   3. ✓ Pagamento registrado\n";
    echo "   4. ✓ Status do serviço automaticamente atualizado para pending\n";
} else {
    echo "\n❌ TESTE FALHOU\n";
}

// Limpar
$payment->delete();
$invoice->delete();
$serviceLogo->delete();
$service->invoice_id = null;
$service->save();
$service->delete();

echo "\n✓ Dados de teste removidos\n";
