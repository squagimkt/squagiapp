<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Carbon\Carbon;

$start = Carbon::parse('2025-01-01');
$end = Carbon::parse('2026-01-31');

echo "=== MASTERS BY COMPANY ===\n\n";

// Company 1 (Squagi)
$c1_masters = \App\Models\Invoice::query()
    ->where('company_id', 1)
    ->where('type', 'Assinatura')
    ->where('status', '!=', 'canceled')
    ->whereDate('date', '>=', $start)
    ->whereDate('date', '<=', $end)
    ->whereNull('parent_invoice_id')
    ->get();

echo "Company 1 (Squagi) - Masters:\n";
echo "  Count: " . $c1_masters->count() . "\n";
$c1_masters->each(function($m) {
    echo "    ID: {$m->id}, Total: R$ " . number_format($m->total, 2, ',', '.') . "\n";
});

echo "\n";

// Company 2 (Leo)
$c2_masters = \App\Models\Invoice::query()
    ->where('company_id', 2)
    ->where('type', 'Assinatura')
    ->where('status', '!=', 'canceled')
    ->whereDate('date', '>=', $start)
    ->whereDate('date', '<=', $end)
    ->whereNull('parent_invoice_id')
    ->get();

echo "Company 2 (Leo) - Masters:\n";
echo "  Count: " . $c2_masters->count() . "\n";
$c2_masters->each(function($m) {
    echo "    ID: {$m->id}, Total: R$ " . number_format($m->total, 2, ',', '.') . "\n";
});

echo "\n";

// All companies
$all_masters = \App\Models\Invoice::query()
    ->where('type', 'Assinatura')
    ->where('status', '!=', 'canceled')
    ->whereDate('date', '>=', $start)
    ->whereDate('date', '<=', $end)
    ->whereNull('parent_invoice_id')
    ->get();

echo "All Companies - Masters:\n";
echo "  Count: " . $all_masters->count() . "\n";
echo "  Total Value: R$ " . number_format($all_masters->sum('total'), 2, ',', '.') . "\n";

// Calculate ticket médio
$all_paid = \App\Models\Invoice::query()
    ->where('type', 'Assinatura')
    ->where('status', 'paid')
    ->whereDate('date', '>=', $start)
    ->whereDate('date', '<=', $end)
    ->sum('total');

$all_paid_count = \App\Models\Invoice::query()
    ->where('type', 'Assinatura')
    ->where('status', 'paid')
    ->whereDate('date', '>=', $start)
    ->whereDate('date', '<=', $end)
    ->count();

echo "  Paid Value: R$ " . number_format($all_paid, 2, ',', '.') . "\n";
echo "  Paid Count: " . $all_paid_count . "\n";
echo "  Ticket Médio: R$ " . number_format($all_paid > 0 ? $all_paid / $all_paid_count : 0, 2, ',', '.') . "\n";
