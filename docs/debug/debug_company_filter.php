<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = \Illuminate\Http\Request::capture()
);

$user = \App\Models\User::first();
echo "✓ User: {$user->email}\n";
echo "✓ Role: {$user->role}\n";
echo "✓ Company ID: " . ($user->company_id ?: "NENHUMA (admin global)") . "\n\n";

$isAdmin = $user->role === 'admin';
$companyIds = $isAdmin && !$user->company_id 
    ? \App\Models\Company::pluck('id')->toArray()
    : ($user->company_id ? [$user->company_id] : []);

echo "📦 Companies que vai buscar: " . implode(', ', $companyIds) . "\n\n";

// Check all expenses
$allExpenses = \App\Models\Expense::whereIn('status', ['paid', 'pago', 'Pago'])->get();
echo "✓ Total de despesas pagas (sem filtro company): " . $allExpenses->count() . "\n";
foreach ($allExpenses as $exp) {
    echo "  ID: {$exp->id}, Company: {$exp->company_id}, Nome: {$exp->name}, Status: {$exp->status}\n";
}

echo "\n";

// Check filtered by company
$companyFiltered = \App\Models\Expense::whereIn('company_id', $companyIds)
    ->whereIn('status', ['paid', 'pago', 'Pago'])
    ->get();

echo "✓ Despesas pagas filtradas por company " . implode(', ', $companyIds) . ": " . $companyFiltered->count() . "\n";
foreach ($companyFiltered as $exp) {
    echo "  ID: {$exp->id}, Company: {$exp->company_id}, Nome: {$exp->name}, Status: {$exp->status}\n";
}
