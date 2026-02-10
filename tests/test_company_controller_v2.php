<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$company = \App\Models\Company::find(1);

echo "=== CompanyController.subscriptions() NEW LOGIC ===\n\n";
echo "Company: " . $company->name . "\n\n";

// Same query as the controller now
$subscriptions = $company->invoices()
    ->where('type', 'Assinatura')
    ->where('status', '!=', 'canceled')
    ->whereNull('parent_invoice_id')  // Only masters
    ->whereDoesntHave('childInvoices', function ($query) {
        $query->where('status', 'canceled');
    })
    ->with(['payments', 'asaas', 'childInvoices.payments'])
    ->orderBy('created_at', 'desc')
    ->get();

echo "Active Subscriptions (no canceled master and no canceled children):\n";
echo "Count: " . $subscriptions->count() . "\n\n";

foreach ($subscriptions as $sub) {
    echo "ID: {$sub->id}, Status: {$sub->status}, Total: R$ " . number_format($sub->total, 2, ',', '.') . "\n";
    if ($sub->childInvoices && $sub->childInvoices->count() > 0) {
        echo "  Children:\n";
        $sub->childInvoices->each(function($child) {
            echo "    - ID: {$child->id}, Status: {$child->status}\n";
        });
    }
}

echo "\n";
echo "Expected result: Only Master #52 (Master #45 excluded because child #47 is canceled)\n";
