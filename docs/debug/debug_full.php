<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use App\Models\Invoice;

// Verificar se há autenticação
auth()->loginUsingId(1);
$user = auth()->user();

echo "=== DEBUG AUTENTICAÇÃO ===\n";
echo "Usuário autenticado: " . ($user ? $user->email : "NÃO") . "\n";
echo "ID: " . ($user ? $user->id : "N/A") . "\n";

if (!$user) {
    echo "❌ ERRO: Nenhum usuário encontrado!\n";
    exit(1);
}

$companies = $user->companies;
echo "\nEmpresas vinculadas: " . $companies->count() . "\n";
foreach ($companies as $c) {
    echo "  - {$c->name} (ID: {$c->id})\n";
}

if ($companies->isEmpty()) {
    echo "❌ CRÍTICO: Usuário não tem empresas vinculadas!\n";
    echo "Isso explica por que não há dados no statement!\n";
    exit(1);
}

$companyIds = $companies->pluck('id');

// Teste 1: Contar faturas
$allInvoices = Invoice::all();
echo "\n=== FATURAS ===\n";
echo "Total no sistema: " . $allInvoices->count() . "\n";

// Teste 2: Faturas pagas
$paidInvoices = Invoice::where('status', 'paid')->get();
echo "Total com status='paid': " . $paidInvoices->count() . "\n";

// Teste 3: Faturas pagas da empresa do usuário
$userPaidInvoices = Invoice::whereIn('company_id', $companyIds)
    ->where('status', 'paid')
    ->get();

echo "Total da empresa " . $companies->first()->name . " com status='paid': " . $userPaidInvoices->count() . "\n";

if ($userPaidInvoices->count() > 0) {
    echo "\n✅ Faturas encontradas:\n";
    foreach ($userPaidInvoices as $inv) {
        echo "  - ID: {$inv->id}, Data: {$inv->date}, Valor: R$ {$inv->value}\n";
    }
} else {
    echo "\n❌ Nenhuma fatura paga encontrada!\n";
}

// Teste 4: Verificar a data
echo "\n=== VERIFICAÇÃO DE DATAS ===\n";
if ($userPaidInvoices->count() > 0) {
    foreach ($userPaidInvoices as $inv) {
        $date = \Carbon\Carbon::parse($inv->date);
        echo "Fatura {$inv->id}: {$date->format('Y-m-d')} (Timestamp: {$inv->date})\n";
    }
}
