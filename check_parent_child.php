<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Find any invoice that has children
$parentInvoices = \App\Models\Invoice::whereNotNull('parent_invoice_id')->limit(1)->get();

if ($parentInvoices->count() > 0) {
    $child = $parentInvoices->first();
    $parent = $child->parentInvoice;
    
    echo "=== FATURA PAI ===\n";
    echo "ID: " . $parent->id . "\n";
    echo "Hash: " . $parent->hash . "\n";
    echo "Type: " . $parent->type . "\n";
    echo "Total Cycles: " . $parent->total_cycles . "\n";
    echo "Recurrence Period: " . $parent->recurrence_period . "\n";
    
    echo "\n=== FATURA FILHA ===\n";
    echo "ID: " . $child->id . "\n";
    echo "Hash: " . $child->hash . "\n";
    echo "Type: " . $child->type . "\n";
    echo "Total Cycles: " . $child->total_cycles . "\n";
    echo "Recurrence Period: " . $child->recurrence_period . "\n";
    echo "Parent Invoice ID: " . $child->parent_invoice_id . "\n";
} else {
    echo "Nenhuma fatura filha encontrada\n";
}
