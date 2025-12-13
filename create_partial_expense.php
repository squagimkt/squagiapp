<?php
require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

use App\Models\Expense;
use App\Models\ExpensePayment;
use App\Models\User;
use App\Models\Company;
use App\Models\ExpenseCategory;
use App\Enums\StatusEnum;

// Encontrar ou criar usuário e empresa para teste
$user = User::where('role', 'admin')->first() ?? User::first();
$company = Company::first();
$category = ExpenseCategory::first();

if (!$company || !$category) {
    echo "Erro: Empresa ou categoria não encontrada.\n";
    exit(1);
}

// Criar uma despesa de teste
$expense = Expense::create([
    'company_id' => $company->id,
    'category_id' => $category->id,
    'user_id' => $user->id,
    'name' => 'Despesa Parcialmente Paga - Teste',
    'type' => 'fixa',
    'value' => 1000.00,
    'status' => StatusEnum::EXPENSE_PENDING,
    'payment_limit_date' => now()->addDays(15),
]);

// Criar um pagamento parcial (50% da despesa)
ExpensePayment::create([
    'expense_id' => $expense->id,
    'value' => 500.00,
    'payment_date' => now(),
]);

echo "Despesa criada:\n";
echo "ID: {$expense->id}\n";
echo "Nome: {$expense->name}\n";
echo "Valor: R$ " . number_format($expense->value, 2, ',', '.') . "\n";
echo "Pago: R$ 500,00\n";
echo "Status no DB: {$expense->status}\n";

// Recarregar e verificar
$expense->refresh();
$expense->load('payments');
$paidValue = $expense->payments->sum('value');

echo "\nVerificação:\n";
echo "Valor pago: R$ " . number_format($paidValue, 2, ',', '.') . "\n";
echo "Status label calculado: " . ($expense->status === StatusEnum::EXPENSE_PENDING && $paidValue > 0.01 && $paidValue < $expense->value ? 'partial' : $expense->status) . "\n";
?>
