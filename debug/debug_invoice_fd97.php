<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$invoice = \App\Models\Invoice::where('hash', 'fd97c3fbea4926e7c37c487f4adbb85f')->with('parentInvoice')->first();

if ($invoice) {
    echo "=== FATURA FILHA ===\n";
    echo "ID: " . $invoice->id . "\n";
    echo "Hash: " . $invoice->hash . "\n";
    echo "Type: " . $invoice->type . "\n";
    echo "Total Cycles (filha): " . ($invoice->total_cycles ?? "NULL") . "\n";
    echo "Recurrence Period (filha): " . ($invoice->recurrence_period ?? "NULL") . "\n";
    echo "Parent Invoice ID: " . ($invoice->parent_invoice_id ?? "NULL") . "\n";
    
    if ($invoice->parentInvoice) {
        echo "\n=== FATURA PAI ===\n";
        echo "ID: " . $invoice->parentInvoice->id . "\n";
        echo "Total Cycles (pai): " . ($invoice->parentInvoice->total_cycles ?? "NULL") . "\n";
        echo "Recurrence Period (pai): " . ($invoice->parentInvoice->recurrence_period ?? "NULL") . "\n";
    } else {
        echo "\nParent Invoice não carregado ou não existe\n";
    }
} else {
    echo "Fatura não encontrada\n";
}
