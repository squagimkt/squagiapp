<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use App\Models\Expense;

// Autenticar
auth()->loginUsingId(1);
$user = auth()->user();
$companyIds = $user->companies->pluck('id');

echo "=== DEBUG DESPESAS ===\n";
echo "Company IDs: " . json_encode($companyIds->toArray()) . "\n\n";

// Todas as despesas
$allExpenses = Expense::all();
echo "Total de despesas no sistema: " . $allExpenses->count() . "\n";
echo "Por status:\n";
foreach ($allExpenses->groupBy('status') as $status => $items) {
    echo "  - {$status}: " . $items->count() . "\n";
}
echo "\n";

// Despesas da empresa do usuário
$userExpenses = Expense::whereIn('company_id', $companyIds)->get();
echo "Total de despesas da empresa " . $user->companies->first()->name . ": " . $userExpenses->count() . "\n";
echo "Por status:\n";
foreach ($userExpenses->groupBy('status') as $status => $items) {
    echo "  - {$status}: " . $items->count() . "\n";
}
echo "\n";

// Despesas pagas da empresa
$paidExpenses = Expense::whereIn('company_id', $companyIds)->where('status', 'paid')->get();
echo "Despesas PAGAS da empresa: " . $paidExpenses->count() . "\n";
foreach ($paidExpenses as $exp) {
    echo "  - ID: {$exp->id}, Data: {$exp->payment_limit_date}, Valor: {$exp->value}\n";
}
echo "\n";

// Verificar despesas com company_id NULL ou vazio
$nullCompanyExpenses = Expense::whereNull('company_id')->orWhere('company_id', '')->get();
echo "Despesas com company_id NULL/vazio: " . $nullCompanyExpenses->count() . "\n";
foreach ($nullCompanyExpenses as $exp) {
    echo "  - ID: {$exp->id}, Status: {$exp->status}, Valor: {$exp->value}\n";
}
