<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Test specific invoice and estimate
$invoice = \App\Models\Invoice::where('hash', 'cbbe753d99ca6abb66540b62afd6c7ee')->with(['estimate', 'user'])->first();

if ($invoice) {
    echo "=== FATURA ===\n";
    echo "ID: " . $invoice->id . "\n";
    echo "Hash: " . $invoice->hash . "\n";
    echo "Has estimate: " . ($invoice->estimate ? "YES" : "NO") . "\n";
    
    if ($invoice->estimate) {
        echo "\n=== ORÇAMENTO VINCULADO ===\n";
        echo "ID: " . $invoice->estimate->id . "\n";
        echo "Type: " . $invoice->estimate->type . "\n";
        echo "Is Recurring: " . ($invoice->estimate->is_recurring ? "YES" : "NO") . "\n";
        echo "Recurrence Period: " . $invoice->estimate->recurrence_period . "\n";
        echo "Total Cycles: " . $invoice->estimate->total_cycles . "\n";
    } else {
        echo "\nBuscando orçamentos com invoice_id = " . $invoice->id . "\n";
        $estimates = \App\Models\Estimate::where('invoice_id', $invoice->id)->get();
        echo "Encontrados: " . $estimates->count() . "\n";
        foreach ($estimates as $est) {
            echo "- ID: " . $est->id . ", Type: " . $est->type . "\n";
        }
    }
    
    echo "\nHas user: " . ($invoice->user ? "YES - " . $invoice->user->name : "NO") . "\n";
} else {
    echo "Fatura não encontrada\n";
}

// Test the estimate that's working
echo "\n\n=== ORÇAMENTO FUNCIONANDO ===\n";
$estimate = \App\Models\Estimate::where('hash', '2947970e58d6c8e125f795a5')->with('user')->first();
if ($estimate) {
    echo "ID: " . $estimate->id . "\n";
    echo "Type: " . $estimate->type . "\n";
    echo "Is Recurring: " . ($estimate->is_recurring ? "YES" : "NO") . "\n";
    echo "Recurrence Period: " . $estimate->recurrence_period . "\n";
    echo "Total Cycles: " . $estimate->total_cycles . "\n";
    echo "Invoice ID: " . $estimate->invoice_id . "\n";
    echo "User: " . ($estimate->user ? $estimate->user->name : "NONE") . "\n";
}
