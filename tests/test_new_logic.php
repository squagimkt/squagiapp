<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== TESTING NEW LOGIC ===\n\n";

$companyId = 1;
$company = \App\Models\Company::find($companyId);

echo "Company: " . $company->name . "\n";
echo "Testing CompanyController.subscriptions() new logic:\n\n";

// Test the new query (same as CompanyController now)
$subscriptions = $company->invoices()
    ->where('type', 'Assinatura')
    ->whereNull('parent_invoice_id')  // Only masters
    ->with(['payments', 'asaas', 'childInvoices.payments'])
    ->orderBy('created_at', 'desc')
    ->get();

echo "Total masters (no infinite_recurrence filter): " . $subscriptions->count() . "\n\n";

// Calculate statistics like the controller does
$subscriptionsData = $subscriptions->map(function ($invoice) {
    return [
        'id' => $invoice->id,
        'status' => $invoice->status,
        'total' => $invoice->total,
    ];
});

$statistics = [
    'total' => $subscriptionsData->count(),
    'active' => $subscriptionsData->filter(function ($sub) {
        return $sub['status'] !== 'canceled';
    })->count(),
    'paid' => $subscriptionsData->filter(function ($sub) {
        return $sub['status'] === 'paid';
    })->count(),
    'pending' => $subscriptionsData->filter(function ($sub) {
        return $sub['status'] === 'pending';
    })->count(),
    'total_value' => $subscriptionsData->sum('total'),
];

echo "Statistics:\n";
echo "  Total: " . $statistics['total'] . "\n";
echo "  Active: " . $statistics['active'] . "\n";
echo "  Paid: " . $statistics['paid'] . "\n";
echo "  Pending: " . $statistics['pending'] . "\n";
echo "  Total Value: R$ " . number_format($statistics['total_value'], 2, ',', '.') . "\n\n";

echo "Subscriptions:\n";
$subscriptionsData->each(function($s) {
    echo "  ID: {$s['id']}, Status: {$s['status']}, Total: R$ " . number_format($s['total'], 2, ',', '.') . "\n";
});
