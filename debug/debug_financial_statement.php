<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = \Illuminate\Http\Request::capture()
);

// Get the first user (admin)
$user = \App\Models\User::first();

if (!$user) {
    echo "❌ Nenhum usuário encontrado\n";
    exit(1);
}

echo "✓ Usuário: {$user->email}\n";
echo "✓ ID: {$user->id}\n";

// Check companies
$companies = $user->companies()->get();
echo "\n📦 Empresas do usuário:\n";
if ($companies->isEmpty()) {
    echo "  ❌ Nenhuma empresa vinculada\n";
} else {
    foreach ($companies as $company) {
        echo "  ✓ {$company->id} - {$company->name}\n";
    }
}

// Check invoices
$companyIds = $companies->pluck('id');
$invoices = \App\Models\Invoice::whereIn('company_id', $companyIds)->get();
echo "\n💰 Faturas por status:\n";
$invoicesByStatus = $invoices->groupBy('status');
foreach ($invoicesByStatus as $status => $items) {
    echo "  {$status}: {$items->count()}\n";
}

// Check paid invoices
$paidInvoices = \App\Models\Invoice::whereIn('company_id', $companyIds)->where('status', 'paid')->get();
echo "  💚 Faturas PAGAS: {$paidInvoices->count()}\n";
if ($paidInvoices->count() > 0) {
    foreach ($paidInvoices->take(3) as $inv) {
        echo "     - ID: {$inv->id}, Data: {$inv->date}, Valor: {$inv->value}\n";
    }
}

// Check expenses
$expenses = \App\Models\Expense::whereIn('company_id', $companyIds)->get();
echo "\n💸 Despesas por status:\n";
$expensesByStatus = $expenses->groupBy('status');
foreach ($expensesByStatus as $status => $items) {
    echo "  {$status}: {$items->count()}\n";
}

// Check paid expenses
$paidExpenses = \App\Models\Expense::whereIn('company_id', $companyIds)->where('status', 'pago')->get();
echo "  💚 Despesas PAGAS: {$paidExpenses->count()}\n";
if ($paidExpenses->count() > 0) {
    foreach ($paidExpenses->take(3) as $exp) {
        echo "     - ID: {$exp->id}, Data: {$exp->payment_limit_date}, Valor: {$exp->value}\n";
        
        // Check payments for this expense
        $payments = $exp->payments()->get();
        echo "       Pagamentos: {$payments->count()}\n";
        foreach ($payments->take(2) as $payment) {
            echo "         - Data: {$payment->date}, Valor: {$payment->value}\n";
        }
    }
}

echo "\n";
