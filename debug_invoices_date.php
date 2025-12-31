<?php
require 'vendor/autoload.php';

use App\Models\Invoice;
use Carbon\Carbon;

$startDate = '2025-01-01';
$endDate = '2025-12-31';

echo "=== Faturas EMITIDAS (usando campo 'date') de $startDate até $endDate ===\n";

$invoices = Invoice::whereDate('date', '>=', $startDate)
    ->whereDate('date', '<=', $endDate)
    ->with('company')
    ->orderBy('date', 'DESC')
    ->get();

$total = 0;
foreach ($invoices as $invoice) {
    echo "ID: {$invoice->id} | Data: " . ($invoice->date ? $invoice->date->format('d/m/Y') : 'NULL') . " | Company: {$invoice->company?->name} | Total: " . number_format($invoice->total, 2, ',', '.') . "\n";
    $total += $invoice->total;
}

echo "\nTotal de faturas usando campo 'date': " . count($invoices) . "\n";
echo "Total Faturado: R$ " . number_format($total, 2, ',', '.') . "\n";
