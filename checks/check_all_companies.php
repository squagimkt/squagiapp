<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Carbon\Carbon;

$start = Carbon::parse('2025-01-01');
$end = Carbon::parse('2026-01-31');

echo "=== CHECKING ALL COMPANIES ===\n\n";

// Get all companies
$companies = \App\Models\Company::all();

foreach ($companies as $company) {
    // Masters only (no canceled)
    $masters = $company->invoices()
        ->where('type', 'Assinatura')
        ->where('status', '!=', 'canceled')
        ->whereDate('date', '>=', $start)
        ->whereDate('date', '<=', $end)
        ->whereNull('parent_invoice_id')
        ->count();
    
    // All (no canceled)
    $all = $company->invoices()
        ->where('type', 'Assinatura')
        ->where('status', '!=', 'canceled')
        ->whereDate('date', '>=', $start)
        ->whereDate('date', '<=', $end)
        ->count();
    
    if ($masters > 0 || $all > 0) {
        echo "Company: " . $company->name . " (ID: " . $company->id . ")\n";
        echo "  Masters: " . $masters . "\n";
        echo "  All (incl. children): " . $all . "\n";
        echo "\n";
    }
}

echo "\n=== TOTALS ACROSS ALL COMPANIES ===\n";

// Total masters
$totalMasters = \App\Models\Invoice::query()
    ->where('type', 'Assinatura')
    ->where('status', '!=', 'canceled')
    ->whereDate('date', '>=', $start)
    ->whereDate('date', '<=', $end)
    ->whereNull('parent_invoice_id')
    ->count();

// Total all
$totalAll = \App\Models\Invoice::query()
    ->where('type', 'Assinatura')
    ->where('status', '!=', 'canceled')
    ->whereDate('date', '>=', $start)
    ->whereDate('date', '<=', $end)
    ->count();

echo "Total Masters: " . $totalMasters . "\n";
echo "Total All (incl. children): " . $totalAll . "\n";
