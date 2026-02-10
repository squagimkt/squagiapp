<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Carbon\Carbon;

$startDate = Carbon::parse('2025-01-01');
$endDate = Carbon::parse('2026-01-31');
$companyId = 1;

echo "=== DEBUG: Check date fields ===\n\n";

$subs = \App\Models\Company::find($companyId)->invoices()
    ->where('type', 'Assinatura')
    ->whereNull('parent_invoice_id')
    ->get();

$subs->each(function($s) {
    $parent = $s->parent_invoice_id ? "child" : "MASTER";
    echo "ID: {$s->id} ({$parent})\n";
    echo "  created_at: " . $s->created_at->format('Y-m-d H:i:s') . "\n";
    echo "  date: " . ($s->date ? $s->date->format('Y-m-d H:i:s') : 'null') . "\n";
    echo "  duedate: " . ($s->duedate ? $s->duedate->format('Y-m-d') : 'null') . "\n";
    echo "  infinite_recurrence: " . ($s->infinite_recurrence ? 'yes' : 'no') . "\n";
    echo "  total: R$ " . number_format($s->total, 2, ',', '.') . "\n";
    echo "  status: " . $s->status . "\n\n";
});
