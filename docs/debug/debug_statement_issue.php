<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = \Illuminate\Http\Request::capture()
);

// Check expenses with status paid
$expenses = \App\Models\Expense::whereIn('status', ['paid', 'pago', 'Pago'])->whereBetween('payment_limit_date', ['2026-01-01', '2026-01-31'])->get();
echo "✓ Despesas pagas em janeiro 2026: " . $expenses->count() . "\n";
foreach ($expenses as $exp) {
    echo "  ID: {$exp->id}, Nome: {$exp->name}, Status: {$exp->status}, Data: {$exp->payment_limit_date}, Valor: {$exp->value}\n";
}

echo "\n";

// Check what the API returns
$user = \App\Models\User::first();
$isAdmin = $user->role === 'admin';
$companyIds = $isAdmin && !$user->company_id 
    ? \App\Models\Company::pluck('id')->toArray()
    : ($user->company_id ? [$user->company_id] : []);

$mapped = \App\Models\Expense::whereIn('company_id', $companyIds)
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

echo "✓ Despesas mapeadas (sem filtro de data): " . $mapped->count() . "\n";
foreach ($mapped as $exp) {
    echo "  ID: {$exp['id']}, Nome: {$exp['description']}, Data: {$exp['date']}, Valor: {$exp['amount']}\n";
}

echo "\n";

// Filter by january
$filtered = $mapped->filter(function($item) {
    $itemDate = \Carbon\Carbon::parse($item['date']);
    return $itemDate->year == 2026 && $itemDate->month == 1;
});

echo "✓ Após filtrar por janeiro 2026: " . $filtered->count() . "\n";
foreach ($filtered as $exp) {
    echo "  ID: {$exp['id']}, Nome: {$exp['description']}, Data: {$exp['date']}, Valor: {$exp['amount']}\n";
}
