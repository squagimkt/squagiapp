#!/usr/bin/env php
<?php
/**
 * Script para diagnosticar e corrigir faturas legadas com user_company_id null
 * 
 * Uso:
 *   php scripts/fix_invoice_user_company.php --check     # Apenas verificar
 *   php scripts/fix_invoice_user_company.php --fix       # Aplicar correção
 */

require __DIR__ . '/../bootstrap/app.php';

use Illuminate\Support\Facades\DB;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "\n╔════════════════════════════════════════════════════════════════╗\n";
echo "║  Fix Invoice user_company_id - Diagnóstico e Correção        ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n\n";

$action = $argv[1] ?? '--check';

// 1. Diagnóstico
echo "📊 DIAGNÓSTICO:\n";
echo str_repeat("─", 60) . "\n";

$totalInvoices = DB::table('invoices')->count();
$invoicesWithCompanyId = DB::table('invoices')->whereNotNull('company_id')->count();
$invoicesWithUserCompanyId = DB::table('invoices')->whereNotNull('user_company_id')->count();
$invoicesNeedingFix = DB::table('invoices')
    ->whereNotNull('company_id')
    ->whereNull('user_company_id')
    ->count();

echo "Total de faturas no banco:                   {$totalInvoices}\n";
echo "Faturas com company_id (emitente):          {$invoicesWithCompanyId}\n";
echo "Faturas com user_company_id (pagadora):     {$invoicesWithUserCompanyId}\n";
echo "Faturas que precisam de correção:           {$invoicesNeedingFix}\n";

if ($invoicesNeedingFix === 0) {
    echo "\n✅ Nenhuma fatura precisa de correção!\n\n";
    exit(0);
}

// 2. Mostrar exemplos
echo "\n📋 EXEMPLOS DE FATURAS A CORRIGIR:\n";
echo str_repeat("─", 60) . "\n";

$examples = DB::table('invoices')
    ->select('id', 'company_id', 'user_company_id', 'created_at')
    ->whereNotNull('company_id')
    ->whereNull('user_company_id')
    ->limit(5)
    ->get();

foreach ($examples as $invoice) {
    echo "  FAT-{$invoice->id}: company_id={$invoice->company_id}, user_company_id=NULL\n";
}

if ($invoicesNeedingFix > 5) {
    echo "  ... e mais " . ($invoicesNeedingFix - 5) . " faturas\n";
}

// 3. Aplicar correção (se solicitado)
if ($action === '--fix') {
    echo "\n🔧 APLICANDO CORREÇÃO...\n";
    echo str_repeat("─", 60) . "\n";
    
    $updated = DB::table('invoices')
        ->whereNotNull('company_id')
        ->whereNull('user_company_id')
        ->update([
            'user_company_id' => DB::raw('company_id'),
            'updated_at' => DB::raw('NOW()'),
        ]);
    
    echo "✅ {$updated} faturas corrigidas com sucesso!\n";
    
    // Verificar resultado
    $newCount = DB::table('invoices')
        ->whereNotNull('company_id')
        ->whereNull('user_company_id')
        ->count();
    
    if ($newCount === 0) {
        echo "✨ Todas as faturas agora têm user_company_id preenchido!\n";
    } else {
        echo "⚠️  Ainda restam {$newCount} faturas sem correção\n";
    }
} elseif ($action === '--check') {
    echo "\n💡 PRÓXIMO PASSO:\n";
    echo str_repeat("─", 60) . "\n";
    echo "Para aplicar a correção, execute:\n";
    echo "  php scripts/fix_invoice_user_company.php --fix\n\n";
    echo "Ou execute a migration do Laravel:\n";
    echo "  php artisan migrate\n\n";
} else {
    echo "\n❌ Ação inválida: {$action}\n";
    echo "Opções: --check (padrão), --fix\n\n";
    exit(1);
}

echo "\n";
