<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Carbon\Carbon;

$companyId = 1;
$start = Carbon::parse('2025-01-01');
$end = Carbon::parse('2026-01-31');

echo "=== CHECKING PERIOD 2025-01-01 to 2026-01-31 ===\n\n";

// All assinaturas in period (no parent filter)
$allInPeriod = \App\Models\Invoice::query()
    ->where('company_id', $companyId)
    ->where('type', 'Assinatura')
    ->whereDate('date', '>=', $start)
    ->whereDate('date', '<=', $end)
    ->get();

echo "ALL Assinaturas (no filters, no parent check):\n";
echo "Count: " . $allInPeriod->count() . "\n";
$allInPeriod->each(function($invoice) {
    $parent = $invoice->parent_invoice_id ? "child of #{$invoice->parent_invoice_id}" : "MASTER";
    echo "  ID: {$invoice->id}, Status: {$invoice->status}, Type: $parent, Date: {$invoice->date->format('Y-m-d')}, Total: R$ " . number_format($invoice->total, 2, ',', '.') . "\n";
});

echo "\n\nNon-CANCELED Assinaturas:\n";
$nonCanceled = \App\Models\Invoice::query()
    ->where('company_id', $companyId)
    ->where('type', 'Assinatura')
    ->where('status', '!=', 'canceled')
    ->whereDate('date', '>=', $start)
    ->whereDate('date', '<=', $end)
    ->get();

echo "Count: " . $nonCanceled->count() . "\n";
$nonCanceled->each(function($invoice) {
    $parent = $invoice->parent_invoice_id ? "child of #{$invoice->parent_invoice_id}" : "MASTER";
    echo "  ID: {$invoice->id}, Status: {$invoice->status}, Type: $parent, Date: {$invoice->date->format('Y-m-d')}, Total: R$ " . number_format($invoice->total, 2, ',', '.') . "\n";
});

echo "\n\nMASTERS ONLY (non-canceled):\n";
$masters = \App\Models\Invoice::query()
    ->where('company_id', $companyId)
    ->where('type', 'Assinatura')
    ->where('status', '!=', 'canceled')
    ->whereDate('date', '>=', $start)
    ->whereDate('date', '<=', $end)
    ->whereNull('parent_invoice_id')
    ->get();

echo "Count: " . $masters->count() . "\n";
$masters->each(function($invoice) {
    echo "  ID: {$invoice->id}, Status: {$invoice->status}, Date: {$invoice->date->format('Y-m-d')}, Total: R$ " . number_format($invoice->total, 2, ',', '.') . "\n";
});
