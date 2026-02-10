<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$est3 = \App\Models\Estimate::find(3);
$est4 = \App\Models\Estimate::find(4);

echo "=== ORÇAMENTO 3 ===\n";
if ($est3) {
    echo "ID: {$est3->id}\n";
    echo "Status: {$est3->status}\n";
    echo "Type: {$est3->type}\n";
    echo "Company ID: {$est3->company_id}\n";
    echo "Lead ID: {$est3->lead_id}\n";
    echo "Invoice ID: {$est3->invoice_id}\n";
    echo "Tem items: " . $est3->estimateItems()->count() . "\n";
} else {
    echo "Orçamento 3 não encontrado\n";
}

echo "\n=== ORÇAMENTO 4 ===\n";
if ($est4) {
    echo "ID: {$est4->id}\n";
    echo "Status: {$est4->status}\n";
    echo "Type: {$est4->type}\n";
    echo "Company ID: {$est4->company_id}\n";
    echo "Lead ID: {$est4->lead_id}\n";
    echo "Invoice ID: {$est4->invoice_id}\n";
    echo "Tem items: " . $est4->estimateItems()->count() . "\n";
} else {
    echo "Orçamento 4 não encontrado\n";
}
