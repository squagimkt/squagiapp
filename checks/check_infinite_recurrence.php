<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== CHECKING INFINITE_RECURRENCE ===\n\n";

$company = \App\Models\Company::find(1);
if (!$company) {
    echo "Company not found!\n";
    exit(1);
}

echo "Company: " . $company->name . "\n";
echo "Company ID: " . $company->id . "\n\n";

// Test 1: With infinite_recurrence filter
echo "1. Masters WITH infinite_recurrence=true filter:\n";
$subs = $company->invoices()
    ->where('type', 'Assinatura')
    ->where('infinite_recurrence', true)
    ->whereNull('parent_invoice_id')
    ->get();

echo "   Count: " . $subs->count() . "\n";
$subs->each(function($s) {
    echo "   - ID: {$s->id}, Status: {$s->status}, infinite: " . ($s->infinite_recurrence ? 'true' : 'false') . ", Total: R$ " . number_format($s->total, 2, ',', '.') . "\n";
});

echo "\n2. Masters WITHOUT infinite_recurrence filter:\n";
$subsNoInf = $company->invoices()
    ->where('type', 'Assinatura')
    ->whereNull('parent_invoice_id')
    ->get();

echo "   Count: " . $subsNoInf->count() . "\n";
$subsNoInf->each(function($s) {
    echo "   - ID: {$s->id}, Status: {$s->status}, infinite: " . ($s->infinite_recurrence ? 'true' : 'false') . ", Total: R$ " . number_format($s->total, 2, ',', '.') . "\n";
});

echo "\n3. Check infinite_recurrence distribution for ALL subscriptions:\n";
$allSubs = $company->invoices()
    ->where('type', 'Assinatura')
    ->get();

$infiniteTrue = $allSubs->where('infinite_recurrence', true)->count();
$infiniteFalse = $allSubs->where('infinite_recurrence', false)->count();

echo "   Total subscriptions (all): " . $allSubs->count() . "\n";
echo "   infinite_recurrence = true: " . $infiniteTrue . "\n";
echo "   infinite_recurrence = false: " . $infiniteFalse . "\n";
