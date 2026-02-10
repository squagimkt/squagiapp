<?php
// Quick test to check invoice relationships

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$invoice = \App\Models\Invoice::with(['estimate', 'user'])->first();

if ($invoice) {
    echo "Invoice ID: " . $invoice->id . "\n";
    echo "Has estimate: " . ($invoice->estimate ? "YES (ID: " . $invoice->estimate->id . ")" : "NO") . "\n";
    echo "Has user: " . ($invoice->user ? "YES (" . $invoice->user->name . ")" : "NO") . "\n";
    
    if ($invoice->estimate) {
        echo "\nEstimate Details:\n";
        echo "  Type: " . $invoice->estimate->type . "\n";
        echo "  Status: " . $invoice->estimate->status . "\n";
        echo "  User ID: " . $invoice->estimate->user_id . "\n";
    }
} else {
    echo "No invoices found\n";
}
