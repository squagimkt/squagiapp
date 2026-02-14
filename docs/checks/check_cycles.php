<?php
require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Http\Kernel::class);

use App\Models\Invoice;

$invoices = Invoice::whereIn('id', [6, 7, 8, 9, 10, 11, 12])->get(['id', 'parent_invoice_id', 'cycle_number', 'duedate', 'status']);

foreach ($invoices as $inv) {
    echo "ID: {$inv->id} | Parent: {$inv->parent_invoice_id} | Cycle: {$inv->cycle_number} | Date: {$inv->duedate} | Status: {$inv->status}\n";
}
