<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$invoice = \App\Models\Invoice::where('hash', '3c13319200ae0a733b177ea79c12463b')->first();

if ($invoice) {
    echo "=== FATURA ===\n";
    echo "ID: " . $invoice->id . "\n";
    echo "Type: " . $invoice->type . "\n";
    echo "Is Recurring: " . ($invoice->is_recurring ? "YES" : "NO") . "\n";
    echo "Recurrence Period: " . $invoice->recurrence_period . "\n";
    echo "Total Cycles: " . $invoice->total_cycles . "\n";
    echo "Infinite Recurrence: " . ($invoice->infinite_recurrence ? "YES" : "NO") . "\n";
    echo "Estimate ID: " . ($invoice->estimate ? $invoice->estimate->id : "NONE") . "\n";
} else {
    echo "Fatura não encontrada\n";
}
