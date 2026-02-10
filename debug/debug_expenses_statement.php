<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = \Illuminate\Http\Request::capture()
);

// Simular usuário admin
$user = \App\Models\User::where('role', 'admin')->first();

if (!$user) {
    echo "❌ Nenhum admin encontrado\n";
    exit(1);
}

echo "✓ Usuário: {$user->email} (Role: {$user->role})\n";
echo "✓ Company ID do usuário: " . ($user->company_id ?: "NENHUMA (admin global)") . "\n\n";

// Simular mesma lógica do controller
$isAdmin = $user->role === 'admin';
$companyIds = $isAdmin && !$user->company_id 
    ? \App\Models\Company::pluck('id')->toArray()
    : ($user->company_id ? [$user->company_id] : []);

echo "📦 Companies que vai buscar: " . implode(', ', $companyIds) . "\n\n";

// Buscar despesas PAGAS de janeiro 2026
$startDate = \Carbon\Carbon::createFromDate(2026, 1, 1);
$endDate = \Carbon\Carbon::createFromDate(2026, 1, 31);

echo "📅 Período: {$startDate->format('d/m/Y')} a {$endDate->format('d/m/Y')}\n\n";

// Query 1: Despesas com status pago
$paidExpenses = \App\Models\Expense::whereIn('company_id', $companyIds)
    ->whereIn('status', ['paid', 'pago', 'Pago'])
    ->get();

echo "💚 Total de despesas com status PAGO: {$paidExpenses->count()}\n";
foreach ($paidExpenses as $exp) {
    echo "   - ID: {$exp->id}, Nome: {$exp->name}, Status: {$exp->status}, Data Limite: {$exp->payment_limit_date}, Valor: {$exp->value}\n";
}

echo "\n";

// Query 2: Filtrar pelo período de janeiro
$paidExpensesJan = \App\Models\Expense::whereIn('company_id', $companyIds)
    ->whereIn('status', ['paid', 'pago', 'Pago'])
    ->whereBetween('payment_limit_date', [$startDate, $endDate])
    ->get();

echo "💚 Despesas PAGAS em JANEIRO 2026: {$paidExpensesJan->count()}\n";
foreach ($paidExpensesJan as $exp) {
    echo "   - ID: {$exp->id}, Nome: {$exp->name}, Data Limite: {$exp->payment_limit_date}, Valor: {$exp->value}\n";
}

echo "\n";

// Query 3: Despesas com qualquer status para comparação
$allExpenses = \App\Models\Expense::whereIn('company_id', $companyIds)->get();
echo "📊 Total de despesas (qualquer status): {$allExpenses->count()}\n";

$expensesByStatus = $allExpenses->groupBy('status');
foreach ($expensesByStatus as $status => $items) {
    $count = $items->count();
    $inJan = $items->filter(function($e) use ($startDate, $endDate) {
        return \Carbon\Carbon::parse($e->payment_limit_date)->between($startDate, $endDate);
    })->count();
    echo "   {$status}: {$count} total ({$inJan} em janeiro)\n";
}

echo "\n";

// Simular resposta do listJson
echo "🔍 Simulando resposta do listJson para janeiro 2026:\n";

$expenses = \App\Models\Expense::whereIn('company_id', $companyIds)
    ->whereIn('status', ['paid', 'pago', 'Pago'])
    ->select('id', 'name', 'company_id', 'payment_limit_date', 'value', 'status')
    ->get()
    ->map(function ($expense) {
        return [
            'id' => $expense->id,
            'type' => 'expense',
            'date' => $expense->payment_limit_date,
            'description' => $expense->name ?: "Expense #{$expense->id}",
            'amount' => floatval($expense->value),
            'client_name' => null,
        ];
    });

echo "Total de despesas antes de filtrar: {$expenses->count()}\n";

// Aplicar filtro de data (como no controller)
$startDate = \Carbon\Carbon::createFromDate(2026, 1, 1)->startOfDay();
$endDate = \Carbon\Carbon::createFromDate(2026, 1, 31)->endOfDay();

$filtered = $expenses->filter(fn ($item) => \Carbon\Carbon::parse($item['date'])->between($startDate, $endDate));

echo "Total após filtrar por janeiro: {$filtered->count()}\n\n";

foreach ($filtered as $exp) {
    echo "✓ ID: {$exp['id']}, Descrição: {$exp['description']}, Data: {$exp['date']}, Valor: {$exp['amount']}\n";
}

echo "\n";
