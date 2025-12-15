<?php
/**
 * Diagnóstico: Verificar estado das faturas vinculadas a leads
 */

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Invoice;

echo "=== Diagnóstico: Faturas Vinculadas a Leads ===\n\n";

// Faturas com lead_id mas SEM company_id
$invoicesWithLeadOnly = Invoice::where('lead_id', '!=', null)
    ->where('company_id', null)
    ->limit(5)
    ->get();

echo "1. Faturas com lead_id mas SEM company_id (ainda não convertidas):\n";
if ($invoicesWithLeadOnly->isEmpty()) {
    echo "   ✅ Nenhuma encontrada (todas já foram convertidas)\n";
} else {
    foreach ($invoicesWithLeadOnly as $inv) {
        echo "   Invoice #{$inv->id}: lead_id={$inv->lead_id}, company_id=" . ($inv->company_id ?? 'NULL') . "\n";
    }
}

// Faturas com AMBOS lead_id E company_id
$invoicesWithBoth = Invoice::where('lead_id', '!=', null)
    ->where('company_id', '!=', null)
    ->limit(5)
    ->get();

echo "\n2. Faturas com AMBOS lead_id E company_id (convertidas):\n";
if ($invoicesWithBoth->isEmpty()) {
    echo "   ❌ Nenhuma encontrada\n";
} else {
    foreach ($invoicesWithBoth as $inv) {
        echo "   Invoice #{$inv->id}: lead_id={$inv->lead_id}, company_id={$inv->company_id}\n";
    }
}

// Contar totais
$totalWithLeadOnly = Invoice::where('lead_id', '!=', null)
    ->where('company_id', null)
    ->count();

$totalWithBoth = Invoice::where('lead_id', '!=', null)
    ->where('company_id', '!=', null)
    ->count();

echo "\n3. Resumo:\n";
echo "   Com lead_id mas SEM company_id: {$totalWithLeadOnly}\n";
echo "   Com lead_id E company_id: {$totalWithBoth}\n";

if ($totalWithLeadOnly > 0) {
    echo "\n⚠️  Há faturas com lead_id mas sem company_id!\n";
    echo "   Estas faturas deveriam ter sido atualizadas quando o lead foi convertido.\n";
}

echo "\n✅ Diagnóstico concluído\n";
