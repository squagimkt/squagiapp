<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Check invoice 29 (matrix) and its children
$invoice = \App\Models\Invoice::find(29);

if ($invoice) {
    echo "=== FATURA 29 (MATRIZ) ===\n";
    echo "Type: " . $invoice->type . "\n";
    echo "Total Cycles: " . $invoice->total_cycles . "\n";
    echo "Recurrence Period: " . $invoice->recurrence_period . "\n";
    echo "Parent Invoice ID: " . $invoice->parent_invoice_id . "\n";
    
    // Check for child invoices
    $children = \App\Models\Invoice::where('parent_invoice_id', $invoice->id)->get();
    echo "\nFilhas encontradas: " . $children->count() . "\n";
    
    foreach ($children as $child) {
        echo "\n--- FATURA FILHA " . $child->id . " ---\n";
        echo "Type: " . $child->type . "\n";
        echo "Total Cycles: " . $child->total_cycles . "\n";
        echo "Recurrence Period: " . $child->recurrence_period . "\n";
        echo "Parent Invoice ID: " . $child->parent_invoice_id . "\n";
    }
} else {
    echo "Fatura 29 não encontrada\n";
}
