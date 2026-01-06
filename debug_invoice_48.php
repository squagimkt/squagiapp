<?php

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/bootstrap/app.php';

use App\Models\Invoice;

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    $invoice = Invoice::find(48);
    
    if (!$invoice) {
        echo "Invoice 48 not found\n";
        exit;
    }
    
    echo "=== Invoice 48 Data ===\n";
    echo "ID: " . $invoice->id . "\n";
    echo "Type: " . $invoice->type . "\n";
    echo "Status: " . $invoice->status . "\n";
    echo "Parent Invoice ID: " . ($invoice->parent_invoice_id ?? 'null') . "\n";
    echo "Infinite Recurrence: " . ($invoice->infinite_recurrence ? 'true' : 'false') . "\n";
    echo "Is Recurring: " . ($invoice->is_recurring ? 'true' : 'false') . "\n";
    echo "Recurrence Period: " . ($invoice->recurrence_period ?? 'null') . "\n";
    echo "Total Cycles: " . ($invoice->total_cycles ?? 'null') . "\n";
    echo "\n=== Relationships ===\n";
    
    // Try to load relationships
    $invoice->load(['items', 'payments', 'company', 'lead', 'coupon', 'parentInvoice', 'childInvoices']);
    
    echo "Company ID: " . ($invoice->company_id ?? 'null') . "\n";
    echo "Company: " . ($invoice->company?->name ?? 'null') . "\n";
    echo "Has parentInvoice: " . ($invoice->parentInvoice ? 'yes' : 'no') . "\n";
    echo "Has childInvoices: " . (count($invoice->childInvoices ?? []) > 0 ? 'yes (' . count($invoice->childInvoices) . ')' : 'no') . "\n";
    
    echo "\n=== Full JSON ===\n";
    echo json_encode($invoice, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
    
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "Stack: " . $e->getTraceAsString() . "\n";
}
