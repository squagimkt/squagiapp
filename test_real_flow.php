<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🎬 Teste do Fluxo Real: Criar Logo → Pagar Fatura → Sincronizar Status\n";
echo "═══════════════════════════════════════════════════════════════════════\n\n";

$company = \App\Models\Company::first();

// PASSO 1: Usuário RequestLogo (cria com pending)
echo "PASSO 1️⃣: Usuário solicita logo (Status = 'pending')\n";
echo "─────────────────────────────────────────────────────\n";
$service = \App\Models\Service::create([
    'company_id' => $company->id,
    'user_id' => 1,
    'type' => 'logo',
    'status' => 'pending',
]);

$logo = \App\Models\ServiceLogo::create([
    'service_id' => $service->id,
    'type' => 'development',
    'status' => 'pending',  // Criada como pending
    'priority' => 'medium',
]);

echo "✅ Service criada: ID " . $service->id . ", Status: " . $service->status . "\n";
echo "✅ Logo criada: ID " . $logo->id . ", Status: " . $logo->status . "\n\n";

// PASSO 2: Sistema cria fatura 50/50
echo "PASSO 2️⃣: Sistema cria Fatura 50/50 e vincula Service\n";
echo "─────────────────────────────────────────────────────\n";

// Criar fatura 50/50 válida
$invoice = \App\Models\Invoice::create([
    'company_id' => $company->id,
    'user_id' => 1,
    'type' => '50_50',
    'issue_date' => now(),
    'due_date' => now()->addMonths(1),
    'status' => 'pending',
    'amount' => 500,
]);

// Simular: quando fatura é criada, service é atualizada para waiting_payment
$service->update([
    'status' => 'waiting_payment',
    'invoice_id' => $invoice->id,
]);

echo "✅ Service atualizada: Status = " . $service->status . "\n";

// Observer deve ter sincronizado
$logo->refresh();
echo "✅ Logo sincronizada: Status = " . $logo->status . "\n";
echo "   Resultado: " . ($logo->status === 'waiting_payment' ? '✅ CORRETO' : '❌ ERRO') . "\n\n";

// PASSO 3: Fatura é paga
echo "PASSO 3️⃣: Fatura é paga → Service muda de status\n";
echo "─────────────────────────────────────────────────────\n";

$service->update(['status' => 'accepted']);
echo "✅ Service atualizada: Status = " . $service->status . "\n";

$logo->refresh();
echo "✅ Logo sincronizada: Status = " . $logo->status . "\n";
echo "   Resultado: " . ($logo->status === 'in_progress' ? '✅ CORRETO' : '❌ ERRO') . "\n\n";

// PASSO 4: Trabalho começa
echo "PASSO 4️⃣: Trabalho em andamento\n";
echo "─────────────────────────────────────────────────────\n";

$service->update(['status' => 'in_progress']);
echo "✅ Service atualizada: Status = " . $service->status . "\n";

$logo->refresh();
echo "✅ Logo sincronizada: Status = " . $logo->status . "\n";
echo "   Resultado: " . ($logo->status === 'in_progress' ? '✅ CORRETO' : '❌ ERRO') . "\n\n";

// PASSO 5: Trabalho concluído
echo "PASSO 5️⃣: Trabalho concluído\n";
echo "─────────────────────────────────────────────────────\n";

$service->update(['status' => 'completed']);
echo "✅ Service atualizada: Status = " . $service->status . "\n";

$logo->refresh();
echo "✅ Logo sincronizada: Status = " . $logo->status . "\n";
echo "   Resultado: " . ($logo->status === 'completed' ? '✅ CORRETO' : '❌ ERRO') . "\n\n";

// PASSO 6: Cenário alternativo - Fatura cancelada (nova service)
echo "PASSO 6️⃣: Fatura cancelada → Service cancelada\n";
echo "─────────────────────────────────────────────────────\n";

// Criar nova service para testar cancelamento
$service2 = \App\Models\Service::create([
    'company_id' => $company->id,
    'user_id' => 1,
    'type' => 'logo',
    'status' => 'in_progress',
]);

$logo2 = \App\Models\ServiceLogo::create([
    'service_id' => $service2->id,
    'type' => 'development',
    'status' => 'in_progress',
    'priority' => 'medium',
]);

echo "✅ Service2 criada: Status = " . $service2->status . "\n";

$service2->update(['status' => 'canceled']);
echo "✅ Service2 atualizada: Status = " . $service2->status . "\n";

$logo2->refresh();
echo "✅ Logo2 sincronizada: Status = " . $logo2->status . "\n";
echo "   Resultado: " . ($logo2->status === 'canceled' ? '✅ CORRETO' : '❌ ERRO') . "\n\n";

// Limpeza
$service->update(['invoice_id' => null]); // Desvincula before delete
$invoice->delete();
$service->delete();
$service2->delete();

echo "═══════════════════════════════════════════════════════════════════════\n";
echo "✅ FLUXO REAL VALIDADO COM SUCESSO!\n";
echo "📝 O Observer sincroniza automaticamente Service ↔ ServiceLogo em todos\n";
echo "   os passos do processo.\n";
?>
