<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Carbon\Carbon;

$startDate = Carbon::parse('2025-01-01');
$endDate = Carbon::parse('2026-01-31');
$companyId = 1;

echo "=== CHECKING DISCREPANCY ===\n\n";
echo "Period: " . $startDate->format('Y-m-d') . " to " . $endDate->format('Y-m-d') . "\n";
echo "Company ID: " . $companyId . "\n\n";

// CompanyController.subscriptions() logic
echo "1. CompanyController.subscriptions() - WITH infinite_recurrence=true:\n";
$controller = \App\Models\Company::find($companyId)->invoices()
    ->where('type', 'Assinatura')
    ->where('infinite_recurrence', true)
    ->whereNull('parent_invoice_id')
    ->get();
echo "   Total: " . $controller->count() . "\n";
$controller->each(function($s) {
    echo "   - ID: {$s->id}, Status: {$s->status}, infinite: " . ($s->infinite_recurrence ? 'yes' : 'no') . ", Total: R$ " . number_format($s->total, 2, ',', '.') . "\n";
});

echo "\n2. ReportsController.getAssinaturaMetrics() - WITHOUT infinite_recurrence filter:\n";
$reports = \App\Models\Company::find($companyId)->invoices()
    ->where('type', 'Assinatura')
    ->where('status', '!=', 'canceled')
    ->whereDate('date', '>=', $startDate)
    ->whereDate('date', '<=', $endDate)
    ->whereNull('parent_invoice_id')
    ->get();
echo "   Total (all masters, not canceled, in date range): " . $reports->count() . "\n";
$reports->each(function($s) {
    echo "   - ID: {$s->id}, Status: {$s->status}, infinite: " . ($s->infinite_recurrence ? 'yes' : 'no') . ", Date: " . $s->date->format('Y-m-d') . ", Total: R$ " . number_format($s->total, 2, ',', '.') . "\n";
});

echo "\n3. Let's check all invoices (with parent) to understand the full picture:\n";
$all = \App\Models\Company::find($companyId)->invoices()
    ->where('type', 'Assinatura')
    ->whereDate('date', '>=', $startDate)
    ->whereDate('date', '<=', $endDate)
    ->get();
echo "   Total subscriptions (all, in period): " . $all->count() . "\n";
$all->each(function($s) {
    $parent = $s->parent_invoice_id ? "child of #{$s->parent_invoice_id}" : "MASTER";
    echo "   - ID: {$s->id}, Status: {$s->status}, infinite: " . ($s->infinite_recurrence ? 'yes' : 'no') . ", Type: {$parent}, Total: R$ " . number_format($s->total, 2, ',', '.') . "\n";
});
