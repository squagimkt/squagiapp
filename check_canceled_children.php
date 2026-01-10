<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Carbon\Carbon;

$start = Carbon::parse('2025-01-01');
$end = Carbon::parse('2026-01-31');

echo "=== CHECKING MASTER + CHILDREN STATUS ===\n\n";

$companyId = 1;

// Get all masters
$masters = \App\Models\Invoice::query()
    ->where('company_id', $companyId)
    ->where('type', 'Assinatura')
    ->whereNull('parent_invoice_id')
    ->with('childInvoices')
    ->get();

echo "Company 1 (Squagi) - Masters:\n\n";

foreach ($masters as $master) {
    $children = $master->childInvoices ?? collect();
    
    echo "Master ID: {$master->id}\n";
    echo "  Status: {$master->status}\n";
    echo "  Total: R$ " . number_format($master->total, 2, ',', '.') . "\n";
    echo "  Children count: " . $children->count() . "\n";
    
    if ($children->count() > 0) {
        echo "  Children:\n";
        foreach ($children as $child) {
            echo "    - ID: {$child->id}, Status: {$child->status}, Date: {$child->date->format('Y-m-d')}\n";
        }
        
        // Check if any child is canceled
        $hasCanceledChild = $children->where('status', 'canceled')->count() > 0;
        echo "  Has canceled child? " . ($hasCanceledChild ? "YES" : "NO") . "\n";
    }
    
    echo "\n";
}

echo "=== QUESTION ===\n";
echo "Should Master ID 45 be counted as ACTIVE if:\n";
echo "  - Master status: paid ✓\n";
echo "  - But child #47 status: canceled ✗\n";
echo "\nCurrent logic: YES, it's counted (master is not canceled)\n";
echo "Alternative logic: NO, it shouldn't be counted (has canceled child)\n";
