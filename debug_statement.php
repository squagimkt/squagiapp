<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use App\Models\Invoice;
use App\Models\Expense;
use Illuminate\Support\Facades\Auth;

// Simular autenticação do primeiro usuário
$user = User::first();

if (!$user) {
    echo "❌ Nenhum usuário encontrado\n";
    exit;
}

echo "=== DEBUG STATEMENT ===\n\n";
echo "Usuário: " . $user->email . "\n";
echo "ID: " . $user->id . "\n";
echo "Role: " . $user->role . "\n\n";

// Verificar empresas do usuário
$companies = $user->companies;
echo "Empresas vinculadas: " . $companies->count() . "\n";
foreach ($companies as $company) {
    echo "  - ID: {$company->id}, Nome: {$company->name}\n";
}
echo "\n";

// Se admin, mostrar dados brutos
if ($user->role === 'admin') {
    echo "⚠️ Usuário é ADMIN - Suas empresas podem estar vazias\n";
    echo "Mas as faturas devem estar em alguma empresa\n\n";
}

// Buscar faturas por status
$allInvoices = Invoice::all();
echo "Total de FATURAS no sistema: " . $allInvoices->count() . "\n";
echo "Faturas por status:\n";
foreach ($allInvoices->groupBy('status') as $status => $items) {
    echo "  - {$status}: " . $items->count() . "\n";
}
echo "\n";

// Buscar despesas por status
$allExpenses = Expense::all();
echo "Total de DESPESAS no sistema: " . $allExpenses->count() . "\n";
echo "Despesas por status:\n";
foreach ($allExpenses->groupBy('status') as $status => $items) {
    echo "  - {$status}: " . $items->count() . "\n";
}
echo "\n";

// Buscar paid invoices
$paidInvoices = Invoice::where('status', 'paid')->get();
echo "Faturas com status='paid': " . $paidInvoices->count() . "\n";
foreach ($paidInvoices->take(5) as $inv) {
    echo "  - ID: {$inv->id}, Company: {$inv->company_id}, Valor: {$inv->value}\n";
}
echo "\n";

// Buscar pago expenses
$paidExpenses = Expense::where('status', 'pago')->get();
echo "Despesas com status='pago': " . $paidExpenses->count() . "\n";
foreach ($paidExpenses->take(5) as $exp) {
    echo "  - ID: {$exp->id}, Company: {$exp->company_id}, Valor: {$exp->value}\n";
}
echo "\n";

// Simular a query do controller
$companyIds = $user->companies->pluck('id');
echo "Company IDs do usuário: [" . $companyIds->implode(', ') . "]\n";

if ($companyIds->isEmpty()) {
    echo "❌ PROBLEMA: Usuário não tem empresas vinculadas!\n";
    echo "O controller vai retornar vazio para statement\n";
    echo "\nSoluções:\n";
    echo "1. Vincular empresas ao usuário na tabela company_users\n";
    echo "2. OU modificar o controller para admin ver todas as transações\n";
} else {
    $userInvoices = Invoice::whereIn('company_id', $companyIds)->where('status', 'paid')->get();
    $userExpenses = Expense::whereIn('company_id', $companyIds)->where('status', 'pago')->get();
    
    echo "Faturas PAGAS das empresas do usuário: " . $userInvoices->count() . "\n";
    echo "Despesas PAGAS das empresas do usuário: " . $userExpenses->count() . "\n";
}
