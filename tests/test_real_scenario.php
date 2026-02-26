<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Invoice;
use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\Company;
use Illuminate\Support\Facades\Event;

echo "🧪 Teste: Reproduzir cenário do usuário\n";
echo "========================================\n\n";

// Pegar primeira empresa
$company = Company::first();
if (!$company) {
    echo "❌ Nenhuma empresa encontrada\n";
    exit(1);
}

echo "Passo 1: Criar um serviço com status 'waiting_payment'\n";
$service = Service::create([
    'company_id' => $company->id,
    'type' => 'logo',
    'status' => 'waiting_payment',
    'user_id' => 1,
]);
echo "✓ Serviço criado (ID: {$service->id}, Status: {$service->status})\n";

echo "\nPasso 2: Criar service_logo\n";
$serviceLogo = ServiceLogo::create([
    'service_id' => $service->id,
    'type' => 'development',
    'status' => 'waiting_payment',
]);
echo "✓ Service Logo criado (ID: {$serviceLogo->id}, Status: {$serviceLogo->status})\n";

echo "\nPasso 3: Criar fatura 50/50 vinculada ao serviço\n";
$invoice = Invoice::create([
    'company_id' => $company->id,
    'type' => '50/50',
    'service_id' => $service->id,
    'total' => 1000,
    'status' => 'pending',
    'duedate' => now()->addDays(7),
]);
echo "✓ Fatura 50/50 criada (ID: {$invoice->id}, Service ID: {$invoice->service_id})\n";

echo "\nPasso 4: Registrar pagamento manualmente\n";
$payment = \App\Models\InvoicePayment::create([
    'invoice_id' => $invoice->id,
    'value' => $invoice->total,
    'paymentmethod' => 'manual',
    'date' => now(),
    'daterecorded' => now(),
    'note' => 'Pagamento manual teste',
]);
echo "✓ Pagamento registrado (ID: {$payment->id})\n";

echo "\n🔍 Verificando resultados...\n";
$invoice->refresh();
$service->refresh();
$serviceLogo->refresh();

echo "Status da fatura: {$invoice->status} (esperado: paid)\n";
echo "Status do serviço: {$service->status} (esperado: pending)\n";
echo "Status do service_logo: {$serviceLogo->status} (esperado: pending)\n\n";

if ($service->status === 'pending' && $serviceLogo->status === 'pending') {
    echo "✅ OK! Status foi atualizado corretamente\n";
} else {
    echo "❌ PROBLEMA! Status NÃO foi atualizado\n";
    echo "   - Serviço: {$service->status} (deveria ser pending)\n";
    echo "   - ServiceLogo: {$serviceLogo->status} (deveria ser pending)\n";
}

// Limpar
$serviceLogo->delete();
$service->delete();
$invoice->delete();
$payment->delete();
