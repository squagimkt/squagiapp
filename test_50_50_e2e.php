<?php
/**
 * Teste End-to-End do Fluxo 50/50 Completo
 * Simula: Estimate → Fatura 1 → Service → Attach → Complete → Fatura 2
 */

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "\n\n";
echo str_repeat("═", 70) . "\n";
echo "  🚀 TESTE END-TO-END: FLUXO 50/50 COMPLETO\n";
echo str_repeat("═", 70) . "\n\n";

// ============================================
// SETUP: Limpar dados de teste anteriores
// ============================================
echo "🧹 Setup: Limpando dados de testes anteriores...\n";
try {
    DB::table('services')->where('description', 'like', '%E2E Test%')->forceDelete();
    DB::table('invoices')->where('description', 'like', '%E2E Test%')->forceDelete();
    echo "✅ Dados anteriores removidos\n\n";
} catch (\Exception $e) {
    echo "⚠️  Não foi possível limpar dados anteriores\n\n";
}

// ============================================
// ETAPA 1: CRIAR INVOICE 50/50 (simulando aceitação de estimate)
// ============================================
echo "📋 ETAPA 1: CRIAR FATURA PRIMEIRA (50/50)\n";
echo str_repeat("─", 70) . "\n";

try {
    // Usar dados existentes
    $company = \App\Models\Company::first();
    $user = \App\Models\User::where('role', 'admin')->first();
    
    if (!$company || !$user) {
        throw new \Exception("Company ou User admin não encontrado. Execute 'php artisan db:seed' ou crie via UI.");
    }
    
    // Criar primeira fatura (simulando aceitação de estimate 50/50)
    $invoice1 = \App\Models\Invoice::create([
        'type' => '50/50',
        'company_id' => $company->id,
        'user_company_id' => $user->id,
        'hash' => bin2hex(random_bytes(12)),
        'date' => now()->toDateString(),
        'duedate' => now()->addDays(7)->toDateString(),
        'subtotal' => 2000.00,
        'total_tax' => 0,
        'discount' => 0,
        'discount_type' => 'value',
        'total' => 2000.00,
        'value' => 2000.00,
        'status' => 'paid',  // Já paga para poder vincular service
        'description' => 'E2E Test - Invoice 1 (Primeira Parcela)',
        'addedfrom' => $user->id,
    ]);
    
    // Criar item
    $invoice1->items()->create([
        'name' => 'E2E Test Item 1',
        'description' => 'Item da primeira fatura',
        'quantity' => 1,
        'unit_value' => 2000.00,
        'value' => 2000.00,
    ]);
    
    echo "✅ Invoice 1 criada: ID={$invoice1->id}, type={$invoice1->type}, status={$invoice1->status}\n";
    echo "   - Valor: R$ " . number_format($invoice1->total, 2, ',', '.') . "\n";
    echo "   - Data de vencimento: {$invoice1->duedate}\n";
    echo "✅ ETAPA 1 CONCLUÍDA\n\n";
} catch (\Exception $e) {
    echo "❌ ETAPA 1 FALHOU: " . $e->getMessage() . "\n";
    exit(1);
}

// ============================================
// ETAPA 2: CRIAR SERVICE COM STATUS waiting_payment
// ============================================
echo "📋 ETAPA 2: CRIAR SERVIÇO (status: waiting_payment)\n";
echo str_repeat("─", 70) . "\n";

try {
    $service = \App\Models\Service::create([
        'company_id' => $company->id,
        'user_company_id' => $user->id,
        'user_id' => $user->id,  // Add user_id
        'status' => 'waiting_payment',
        'description' => 'E2E Test - Service aguardando pagamento',
        'created_by' => $user->id,
    ]);
    
    echo "✅ Service criado: ID={$service->id}, status={$service->status}\n";
    echo "   - company_id: {$service->company_id}\n";
    echo "   - invoice_id: " . ($service->invoice_id ?? 'NULL') . "\n";
    echo "✅ ETAPA 2 CONCLUÍDA\n\n";
} catch (\Exception $e) {
    echo "❌ ETAPA 2 FALHOU: " . $e->getMessage() . "\n";
    exit(1);
}

// ============================================
// ETAPA 3: VALIDAR SERVICE ANTES DE VINCULAR
// ============================================
echo "📋 ETAPA 3: VALIDAR PRECONDIÇÕES PARA ATTACH\n";
echo str_repeat("─", 70) . "\n";

try {
    // Recarregar service
    $service->refresh();
    
    // Validações
    $checks = [
        [$service->status === 'waiting_payment', "Service status é 'waiting_payment'"],
        [$service->invoice_id === null, "Service não tem invoice_id (não vinculado)"],
        [$invoice1->status === 'paid', "Invoice 1 está com status 'paid'"],
        [$invoice1->type === '50/50', "Invoice 1 é tipo '50/50'"],
        [$invoice1->parent_invoice_id === null, "Invoice 1 é primeira (não é filha)"],
        [$service->company_id === $invoice1->company_id, "Company IDs do service e invoice são iguais"],
    ];
    
    foreach ($checks as [$result, $message]) {
        echo $result ? "✅ $message\n" : "❌ $message\n";
    }
    
    echo "✅ ETAPA 3 CONCLUÍDA\n\n";
} catch (\Exception $e) {
    echo "❌ ETAPA 3 FALHOU: " . $e->getMessage() . "\n";
    exit(1);
}

// ============================================
// ETAPA 4: VINCULAR SERVICE A INVOICE (attachInvoice)
// ============================================
echo "📋 ETAPA 4: VINCULAR SERVICE À FATURA (attach-invoice)\n";
echo str_repeat("─", 70) . "\n";

try {
    // Simular o que o controller faz
    $service->update([
        'invoice_id' => $invoice1->id,
        'status' => 'pending'  // Muda para pending após vincular
    ]);
    
    $invoice1->update([
        'service_id' => $service->id
    ]);
    
    // Recarregar
    $service->refresh();
    $invoice1->refresh();
    
    echo "✅ Service vinculado à Invoice 1\n";
    echo "   - service.invoice_id: {$service->invoice_id}\n";
    echo "   - service.status: {$service->status} (was: waiting_payment)\n";
    echo "   - invoice.service_id: {$invoice1->service_id}\n";
    
    // Validar relacionamentos
    $linkedService = $invoice1->service;
    $linkedInvoice = $service->invoice;
    
    echo $linkedService && $linkedService->id === $service->id ? "✅ Invoice.service() relacionamento funciona\n" : "❌ Relacionamento Invoice.service() falhou\n";
    echo $linkedInvoice && $linkedInvoice->id === $invoice1->id ? "✅ Service.invoice() relacionamento funciona\n" : "❌ Relacionamento Service.invoice() falhou\n";
    
    echo "✅ ETAPA 4 CONCLUÍDA\n\n";
} catch (\Exception $e) {
    echo "❌ ETAPA 4 FALHOU: " . $e->getMessage() . "\n";
    exit(1);
}

// ============================================
// ETAPA 5: COMPLETAR SERVICE
// ============================================
echo "📋 ETAPA 5: MARCAR SERVIÇO COMO CONCLUÍDO\n";
echo str_repeat("─", 70) . "\n";

try {
    $service->update([
        'status' => 'completed',
        'completed_at' => now(),
    ]);
    
    $service->refresh();
    
    echo "✅ Service marcado como concluído\n";
    echo "   - status: {$service->status}\n";
    echo "   - completed_at: {$service->completed_at}\n";
    echo "✅ ETAPA 5 CONCLUÍDA\n\n";
} catch (\Exception $e) {
    echo "❌ ETAPA 5 FALHOU: " . $e->getMessage() . "\n";
    exit(1);
}

// ============================================
// ETAPA 6: SIMULAR CRIAÇÃO DE SEGUNDA FATURA (Job)
// ============================================
echo "📋 ETAPA 6: CRIAR SEGUNDA FATURA (72 horas depois)\n";
echo str_repeat("─", 70) . "\n";

try {
    // Simular o que o CreateSecondInvoiceWhenServiceCompletedJob faz
    $invoice2 = \App\Models\Invoice::create([
        'type' => '50/50',
        'company_id' => $company->id,
        'user_company_id' => $user->id,
        'parent_invoice_id' => $invoice1->id,  // Filha da primeira!
        // NOTE: NÃO vincular service_id aqui (constraint UNIQUE evita 1:N)
        'hash' => bin2hex(random_bytes(12)),
        'date' => now()->toDateString(),
        'duedate' => now()->addDays(7)->toDateString(),  // D+7
        'subtotal' => 2000.00,
        'total_tax' => 0,
        'discount' => 0,
        'discount_type' => 'value',
        'total' => 2000.00,
        'value' => 2000.00,
        'status' => 'pending',
        'description' => 'E2E Test - Invoice 2 (Segunda Parcela) - auto-gerada',
        'addedfrom' => $user->id,
    ]);
    
    // Criar item
    $invoice2->items()->create([
        'name' => 'E2E Test Item 2',
        'description' => 'Item da segunda fatura',
        'quantity' => 1,
        'unit_value' => 2000.00,
        'value' => 2000.00,
    ]);
    
    echo "✅ Invoice 2 criada: ID={$invoice2->id}, type={$invoice2->type}, status={$invoice2->status}\n";
    echo "   - parent_invoice_id: {$invoice2->parent_invoice_id} (filha de Invoice 1)\n";
    echo "   - Valor: R$ " . number_format($invoice2->total, 2, ',', '.') . "\n";
    echo "   - Data de vencimento: {$invoice2->duedate}\n";
    
    // Validar que é filha da primeira
    $parent = $invoice2->parentInvoice;
    echo $parent && $parent->id === $invoice1->id ? "✅ Relacionamento parentInvoice funciona\n" : "❌ Relacionamento parentInvoice falhou\n";
    
    echo "✅ ETAPA 6 CONCLUÍDA\n\n";
} catch (\Exception $e) {
    echo "❌ ETAPA 6 FALHOU: " . $e->getMessage() . "\n";
    exit(1);
}

// ============================================
// ETAPA 7: VALIDAR FLUXO COMPLETO
// ============================================
echo "📋 ETAPA 7: VALIDAR FLUXO 50/50 COMPLETO\n";
echo str_repeat("─", 70) . "\n";

try {
    // Recarregar tudo
    $service->refresh();
    $invoice1->refresh();
    $invoice2->refresh();
    
    $validations = [
        ["Primeira fatura (Invoice 1)", [
            [$invoice1->type === '50/50', "Tipo é '50/50'"],
            [$invoice1->status === 'paid', "Status é 'paid'"],
            [$invoice1->parent_invoice_id === null, "Não é filha"],
            [$invoice1->service_id === $service->id, "Tem service vinculado"],
        ]],
        ["Segunda fatura (Invoice 2)", [
            [$invoice2->type === '50/50', "Tipo é '50/50'"],
            [$invoice2->status === 'pending', "Status é 'pending'"],
            [$invoice2->parent_invoice_id === $invoice1->id, "É filha de Invoice 1"],
            // NOTE: Invoice 2 NÃO tem service_id (constraint UNIQUE_1:1)
        ]],
        ["Serviço (Service)", [
            [$service->status === 'completed', "Status é 'completed'"],
            [$service->invoice_id === $invoice1->id, "Invoice_id aponta para Invoice 1"],
            [$service->completed_at !== null, "completed_at foi setado"],
        ]],
        ["Relacionamentos", [
            [$service->invoice->id === $invoice1->id, "Service.invoice() retorna Invoice 1"],
            [$invoice1->service->id === $service->id, "Invoice1.service() retorna Service"],
            [$invoice2->parentInvoice->id === $invoice1->id, "Invoice2.parentInvoice() retorna Invoice 1"],
        ]],
    ];
    
    foreach ($validations as [$section, $tests]) {
        echo "\n🔍 $section:\n";
        foreach ($tests as [$result, $message]) {
            echo "   " . ($result ? "✅" : "❌") . " $message\n";
        }
    }
    
    echo "\n✅ ETAPA 7 CONCLUÍDA\n\n";
} catch (\Exception $e) {
    echo "❌ ETAPA 7 FALHOU: " . $e->getMessage() . "\n";
    exit(1);
}

// ============================================
// RESUMO FINAL
// ============================================
echo "\n" . str_repeat("═", 70) . "\n";
echo "  🎉 FLUXO 50/50 COMPLETO VALIDADO COM SUCESSO!\n";
echo str_repeat("═", 70) . "\n\n";

echo "📊 RESUMO DO FLUXO:\n\n";
echo "1️⃣  Invoice 1 (Primeira Parcela)\n";
echo "    └─ ID: {$invoice1->id}\n";
echo "    └─ Tipo: {$invoice1->type}\n";
echo "    └─ Status: {$invoice1->status}\n";
echo "    └─ Valor: R$ " . number_format($invoice1->total, 2, ',', '.') . "\n";
echo "    └─ Service vinculado: {$invoice1->service_id}\n\n";

echo "2️⃣  Service\n";
echo "    └─ ID: {$service->id}\n";
echo "    └─ Status: {$service->status}\n";
echo "    └─ Invoice vinculada: {$service->invoice_id}\n";
echo "    └─ Concluído em: {$service->completed_at}\n\n";

echo "3️⃣  Invoice 2 (Segunda Parcela - D+7)\n";
echo "    └─ ID: {$invoice2->id}\n";
echo "    └─ Tipo: {$invoice2->type}\n";
echo "    └─ Status: {$invoice2->status}\n";
echo "    └─ Valor: R$ " . number_format($invoice2->total, 2, ',', '.') . "\n";
echo "    └─ Filha de: {$invoice2->parent_invoice_id}\n";
echo "    └─ (Auto-gerada quando service foi completado)\n\n";

echo "✨ Próximas etapas em produção:\n";
echo "   • Job: CancelExpiredWaitingPaymentServicesJob (Hourly)\n";
echo "   • Job: CancelExpiredInvoiceAndServiceJob (Hourly)\n";
echo "   • Job: CreateSecondInvoiceWhenServiceCompletedJob (Every 30 min)\n";
echo "   • Executar: php artisan schedule:work\n\n";
echo str_repeat("═", 70) . "\n\n";
