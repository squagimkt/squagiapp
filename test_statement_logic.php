<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use App\Models\Invoice;
use App\Models\Expense;

// Login as first user
auth()->loginUsingId(1);
$user = auth()->user();

// Simulate what the controller does
$companyIds = $user->companies->pluck('id');

echo "Company IDs: " . json_encode($companyIds->toArray()) . "\n\n";

$invoices = Invoice::whereIn('company_id', $companyIds)
    ->where('status', 'paid')
    ->select('id', 'company_id', 'date', 'value', 'status', 'clientnote', 'type as invoice_type')
    ->get()
    ->map(function ($invoice) {
        return [
            'id' => $invoice->id,
            'type' => 'invoice',
            'date' => $invoice->date,
            'description' => $invoice->clientnote ?: "Invoice #{$invoice->id}",
            'amount' => floatval($invoice->value),
            'client_name' => 'N/A',
            'invoice_type' => $invoice->invoice_type,
        ];
    });

echo "Invoices found: " . $invoices->count() . "\n";
foreach ($invoices as $inv) {
    echo "  - " . json_encode($inv) . "\n";
}

// Get paid expenses for user's companies
$expenses = Expense::whereIn('company_id', $companyIds)
    ->where('status', 'paid')
    ->select('id', 'company_id', 'payment_limit_date', 'value', 'status', 'comment')
    ->get()
    ->map(function ($expense) {
        return [
            'id' => $expense->id,
            'type' => 'expense',
            'date' => $expense->payment_limit_date,
            'description' => $expense->comment ?: "Expense #{$expense->id}",
            'amount' => floatval($expense->value),
            'client_name' => null,
        ];
    });

echo "\nExpenses found: " . $expenses->count() . "\n";
foreach ($expenses as $exp) {
    echo "  - " . json_encode($exp) . "\n";
}

// Test date range filter
$statement = $invoices->concat($expenses);
$startDate = '2026-01-01';
$endDate = '2026-01-31';
$start = \Carbon\Carbon::createFromFormat('Y-m-d', $startDate)->startOfDay();
$end = \Carbon\Carbon::createFromFormat('Y-m-d', $endDate)->endOfDay();

$filtered = $statement->filter(fn ($item) => 
    \Carbon\Carbon::parse($item['date']) >= $start && 
    \Carbon\Carbon::parse($item['date']) <= $end
);

echo "\nAfter date filter: " . $filtered->count() . "\n";
foreach ($filtered as $item) {
    echo "  - " . json_encode($item) . "\n";
}
