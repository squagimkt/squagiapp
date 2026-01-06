<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';

use App\Models\Invoice;

try {
    $invoice = Invoice::with(['items', 'payments', 'company', 'lead', 'coupon', 'parentInvoice', 'childInvoices'])->findOrFail(48);
    
    echo "✅ Invoice 48 found!\n";
    echo "Company: " . ($invoice->company?->name ?? 'null') . "\n";
    echo "Type: " . $invoice->type . "\n";
    echo "Status: " . $invoice->status . "\n";
    echo "Parent ID: " . ($invoice->parent_invoice_id ?? 'null') . "\n";
    echo "Items: " . count($invoice->items ?? []) . "\n";
    echo "Payments: " . count($invoice->payments ?? []) . "\n";
    echo "Child Invoices: " . count($invoice->childInvoices ?? []) . "\n";
    
} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Line: " . $e->getLine() . "\n";
}
