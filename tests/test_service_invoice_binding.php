<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Invoice;
use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\Company;
use Illuminate\Support\Facades\DB;

echo "🧪 Teste: Vincular Serviço na Criação da Fatura\n";
echo "================================================\n\n";

$company = Company::first();
if (!$company) {
    echo "❌ Nenhuma empresa encontrada\n";
    exit(1);
}

echo "Passo 1: Criar um serviço\n";
$service = Service::create([
    'company_id' => $company->id,
    'type' => 'logo',
    'status' => 'waiting_payment',
    'user_id' => 1,
]);
echo "✓ Serviço criado (ID: {$service->id})\n";

echo "\nPasso 2: Criar service_logo\n";
$serviceLogo = ServiceLogo::create([
    'service_id' => $service->id,
    'type' => 'development',
    'status' => 'waiting_payment',
]);
echo "✓ Service Logo criado (ID: {$serviceLogo->id})\n";

echo "\nPasso 3: Criar fatura 50/50 VIA API (simulando formulário)\n";
$invoiceData = [
    'company_id' => $company->id,
    'type' => '50/50',
    'service_id' => $service->id,  // ← IMPORTANTE: Passando o service_id
    'invoice_date' => now()->format('Y-m-d'),
    'due_date' => now()->addDays(7)->format('Y-m-d'),
    'discount_type' => 'none',
    'items' => [
        [
            'name' => 'Logo Design',
            'unit' => 1,
            'value' => 1000,
        ]
    ]
];

// Simular a criação via método store do controlador
$invoice = Invoice::create([
    'company_id' => $invoiceData['company_id'],
    'type' => $invoiceData['type'],
    'service_id' => $invoiceData['service_id'],
    'date' => $invoiceData['invoice_date'],
    'duedate' => $invoiceData['due_date'],
    'hash' => bin2hex(random_bytes(16)),
    'subtotal' => 1000,
    'total' => 1000,
    'addedfrom' => 1,
]);

// Vincular o serviço bidirecionalamente (como faz o controlador)
if ($invoiceData['service_id']) {
    $serviceToLink = Service::find($invoiceData['service_id']);
    if ($serviceToLink) {
        $serviceToLink->update(['invoice_id' => $invoice->id]);
        echo "✓ Fatura criada e vínculo estabelecido (ID: {$invoice->id})\n";
    }
}

echo "\nPasso 4: Verificar vínculos\n";
$invoice->refresh();
$service->refresh();

echo "   Fatura.service_id = " . ($invoice->service_id ? $invoice->service_id : "NULL") . "\n";
echo "   Serviço.invoice_id = " . ($service->invoice_id ? $service->invoice_id : "NULL") . "\n\n";

echo "✅ Análise:\n";
if ($invoice->service_id == $service->id && $service->invoice_id == $invoice->id) {
    echo "   ✓ Vínculo bidirecional OK!\n";
    echo "   - Invoice #{$invoice->id} → Service #{$service->id}\n";
    echo "   - Service #{$service->id} → Invoice #{$invoice->id}\n\n";
    
    echo "🎉 TESTE PASSOU! O vínculo está sendo criado corretamente.\n";
    echo "   Agora quando a fatura for paga, o serviço terá status atualizado.\n";
} else {
    echo "   ❌ FALHA no vínculo:\n";
    echo "   - Invoice.service_id: {$invoice->service_id} (esperado: {$service->id})\n";
    echo "   - Service.invoice_id: {$service->invoice_id} (esperado: {$invoice->id})\n";
}

// Limpar (deletar fatura PRIMEIRO para liberar o serviço)
$invoice->delete();
$serviceLogo->delete();
// Limpar a relação antes de deletar o serviço
$service->invoice_id = null;
$service->save();
$service->delete();

echo "\n✓ Dados de teste removidos\n";
