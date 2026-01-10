<?php

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);

// Simulate an HTTP request
$request = \Illuminate\Http\Request::create('/api/financial/statement', 'GET', [
    'start_date' => '2026-01-01',
    'end_date' => '2026-01-31'
]);

// Make authenticated
$user = \App\Models\User::find(1);
$request->setUserResolver(fn () => $user);

$response = $kernel->handle($request);

echo "Status: " . $response->getStatusCode() . "\n";
echo "Content:\n";
echo $response->getContent();
echo "\n";

// Test data from database
echo "\n\n=== Database Check ===\n";
echo "User ID: " . $user->id . "\n";
echo "User companies: " . $user->companies->count() . "\n";
if ($user->companies->count() > 0) {
    echo "Company IDs: " . $user->companies->pluck('id')->join(', ') . "\n";
}

$invoices = \App\Models\Invoice::where('status', 'paid')->count();
$expenses = \App\Models\Expense::where('status', 'paid')->count();
echo "Total invoices paid: $invoices\n";
echo "Total expenses paid: $expenses\n";

// Test filtering
if ($user->companies->count() > 0) {
    $userInvoices = \App\Models\Invoice::whereIn('company_id', $user->companies->pluck('id'))
        ->where('status', 'paid')
        ->count();
    echo "User invoices paid: $userInvoices\n";
}
