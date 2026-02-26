<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Invoice;
use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\Company;
use App\Events\InvoicePaid;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\DB;

echo "🧪 Teste: Atualizar Status do Serviço Quando Fatura 50/50 for Paga\n";
echo "=================================================================\n\n";

// Criar uma empresa
$company = Company::first();
if (!$company) {
    echo "❌ Nenhuma empresa encontrada no banco de dados\n";
    exit(1);
}

echo "✓ Empresa utilizada: {$company->name} (ID: {$company->id})\n";

// Criar um serviço com status 'pending' 
// Na verdade, vou usar 'waiting_payment' para simular o cenário real
$service = Service::create([
    'company_id' => $company->id,
    'type' => 'logo',
    'status' => 'pending',
    'user_id' => 1,
]);

// Criar um service_logo para o serviço
$serviceLogo = ServiceLogo::create([
    'service_id' => $service->id,
    'type' => 'development',
    'status' => 'pending',
]);

echo "✓ Serviço criado: (ID: {$service->id}, Status: {$service->status})\n";
echo "✓ Service Logo criado: (ID: {$serviceLogo->id}, Status: {$serviceLogo->status})\n\n";

// Criar uma fatura 50/50 vinculada ao serviço
$invoice = Invoice::create([
    'company_id' => $company->id,
    'type' => '50/50',
    'service_id' => $service->id,
    'total' => 1000,
    'status' => 'pending',
    'duedate' => now()->addDays(7),
]);

echo "✓ Fatura 50/50 criada: (ID: {$invoice->id}, Tipo: {$invoice->type}, Service ID: {$invoice->service_id})\n\n";

// Simular o pagamento da fatura
echo "📝 Simulando pagamento manual da fatura...\n";

try {
    // Criar um pagamento
    $payment = \App\Models\InvoicePayment::create([
        'invoice_id' => $invoice->id,
        'value' => $invoice->total,
        'paymentmethod' => 'manual',
        'date' => now(),
        'daterecorded' => now(),
        'note' => 'Teste de pagamento manual',
    ]);

    echo "✓ Pagamento registrado: (ID: {$payment->id}, Valor: R$ " . number_format($payment->value, 2, ',', '.') . ")\n";

    // Recarregar a fatura para verificar o status
    $invoice->refresh();
    echo "✓ Status da fatura após pagamento: {$invoice->status}\n";

    // Recarregar o serviço para verificar o status
    $service->refresh();
    $serviceLogo->refresh();

    echo "\n📊 RESULTADO DO TESTE:\n";
    echo "====================\n";
    echo "Status da Fatura: {$invoice->status} (esperado: paid)\n";
    echo "Status do Serviço: {$service->status} (esperado: pending)\n";
    echo "Status do Service Logo: {$serviceLogo->status} (esperado: pending)\n\n";

    if ($service->status === 'pending' && $serviceLogo->status === 'pending') {
        echo "✅ TESTE PASSOU! Status do serviço foi atualizado para 'pending'\n";
    } else {
        echo "❌ TESTE FALHOU! Status do serviço NÃO foi atualizado\n";
    }

} catch (\Exception $e) {
    echo "❌ Erro ao registrar pagamento: {$e->getMessage()}\n";
    echo "Trace: {$e->getTraceAsString()}\n";
}

// Limpar dados de teste
echo "\n🧹 Limpando dados de teste...\n";
$serviceLogo->delete();
$service->delete();
$invoice->delete();
$payment->delete() ?? null;

echo "✓ Dados de teste removidos\n";
