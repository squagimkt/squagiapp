<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Carbon\Carbon;

$start = Carbon::parse('2025-01-01');
$end = Carbon::parse('2026-01-31');

// Replicate exactly what getAssinaturaMetrics does for system report
$query = \App\Models\Invoice::query();
// applyCompanyFilter returns query without modification when companyId is null
$query = $query
    ->where('type', 'Assinatura')
    ->where('status', '!=', 'canceled')
    ->whereDate('date', '>=', $start)
    ->whereDate('date', '<=', $end)
    ->whereNull('parent_invoice_id');

$totalAtivos = $query->count();

echo "Direct query test:\n";
echo "Total with whereNull('parent_invoice_id'): " . $totalAtivos . "\n";

// Get all and show SQL
$all = \App\Models\Invoice::query()
    ->where('type', 'Assinatura')
    ->where('status', '!=', 'canceled')
    ->whereDate('date', '>=', $start)
    ->whereDate('date', '<=', $end);

echo "\n=== Without whereNull ===\n";
echo "Count: " . $all->count() . "\n";
echo "SQL: " . $all->toSql() . "\n";

echo "\n=== With whereNull ===\n";
$with_where_null = clone $all;
$with_where_null = $with_where_null->whereNull('parent_invoice_id');
echo "Count: " . $with_where_null->count() . "\n";
echo "SQL: " . $with_where_null->toSql() . "\n";
