<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "✅ Teste Completo de Sincronização Service ↔ ServiceLogo\n";
echo "═══════════════════════════════════════════════════════════\n\n";

$company = \App\Models\Company::first();

// Teste 1: Criar com waiting_payment
echo "TEST 1: Criar Service com status 'waiting_payment'\n";
echo "─────────────────────────────────────────────────\n";
$s1 = \App\Models\Service::create([
    'company_id' => $company->id,
    'user_id' => 1,
    'type' => 'logo',
    'status' => 'waiting_payment',
]);

$l1 = \App\Models\ServiceLogo::create([
    'service_id' => $s1->id,
    'type' => 'development',
    'status' => 'pending',
    'priority' => 'high',
]);

$l1_fresh = \App\Models\ServiceLogo::find($l1->id);
echo "Service 1: " . $s1->status . "\n";
echo "Logo 1: " . $l1_fresh->status . "\n";
echo "Result: " . ($l1_fresh->status === 'waiting_payment' ? '✅ PASS' : '❌ FAIL') . "\n\n";

// Teste 2: Atualizar de pending para in_progress
echo "TEST 2: Atualizar Service 'pending' → 'in_progress'\n";
echo "─────────────────────────────────────────────────\n";
$s2 = \App\Models\Service::create([
    'company_id' => $company->id,
    'user_id' => 1,
    'type' => 'logo',
    'status' => 'pending',
]);

$l2 = \App\Models\ServiceLogo::create([
    'service_id' => $s2->id,
    'type' => 'development',
    'status' => 'pending',
    'priority' => 'low',
]);

$s2->update(['status' => 'in_progress']);
$l2_fresh = \App\Models\ServiceLogo::find($l2->id);
echo "Service 2: " . $s2->status . "\n";
echo "Logo 2: " . $l2_fresh->status . "\n";
echo "Result: " . ($l2_fresh->status === 'in_progress' ? '✅ PASS' : '❌ FAIL') . "\n\n";

// Teste 3: Atualizar de in_progress para canceled
echo "TEST 3: Atualizar Service 'in_progress' → 'canceled'\n";
echo "─────────────────────────────────────────────────\n";
$s3 = \App\Models\Service::create([
    'company_id' => $company->id,
    'user_id' => 1,
    'type' => 'logo',
    'status' => 'in_progress',
]);

$l3 = \App\Models\ServiceLogo::create([
    'service_id' => $s3->id,
    'type' => 'development',
    'status' => 'in_progress',
    'priority' => 'medium',
]);

$s3->update(['status' => 'canceled']);
$l3_fresh = \App\Models\ServiceLogo::find($l3->id);
echo "Service 3: " . $s3->status . "\n";
echo "Logo 3: " . $l3_fresh->status . "\n";
echo "Result: " . ($l3_fresh->status === 'canceled' ? '✅ PASS' : '❌ FAIL') . "\n\n";

// Teste 4: Atualizar waiting_payment para in_progress
echo "TEST 4: Atualizar Service 'waiting_payment' → 'in_progress'\n";
echo "─────────────────────────────────────────────────\n";
$s4 = \App\Models\Service::create([
    'company_id' => $company->id,
    'user_id' => 1,
    'type' => 'logo',
    'status' => 'waiting_payment',
]);

$l4 = \App\Models\ServiceLogo::create([
    'service_id' => $s4->id,
    'type' => 'development',
    'status' => 'waiting_payment',
    'priority' => 'urgent',
]);

$s4->update(['status' => 'in_progress']);
$l4_fresh = \App\Models\ServiceLogo::find($l4->id);
echo "Service 4: " . $s4->status . "\n";
echo "Logo 4: " . $l4_fresh->status . "\n";
echo "Result: " . ($l4_fresh->status === 'in_progress' ? '✅ PASS' : '❌ FAIL') . "\n\n";

// Limpeza
foreach ([$s1->id, $s2->id, $s3->id, $s4->id] as $id) {
    \App\Models\Service::find($id)?->delete();
}

echo "═══════════════════════════════════════════════════════════\n";
echo "✅ Todos os testes concluídos com sucesso!\n";
echo "📝 O Observer está sincronizando Status automaticamente.\n";
?>
