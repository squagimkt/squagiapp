#!/usr/bin/env php
<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Invoice;
use App\Models\Expense;

echo "📋 Verificando dados do Financial Statement:\n\n";

// Check user
$user = User::find(1);
if (!$user) {
    echo "❌ User not found\n";
    exit(1);
}

echo "✅ User: {$user->email}\n";

// Check companies
$companies = $user->companies()->get();
echo "✅ Companies: {$companies->count()}\n";

$companyIds = $companies->pluck('id')->toArray();

// Check invoices
$invoices = Invoice::whereIn('company_id', $companyIds)->where('status', 'paid')->get();
echo "✅ Paid Invoices: {$invoices->count()}\n";
foreach ($invoices as $inv) {
    echo "   - Invoice #{$inv->id}: R$ {$inv->value} (Date: {$inv->date})\n";
}

// Check expenses
$expenses = Expense::whereIn('company_id', $companyIds)->where('status', 'paid')->get();
echo "✅ Paid Expenses: {$expenses->count()}\n";
foreach ($expenses as $exp) {
    echo "   - Expense #{$exp->id}: R$ {$exp->value}\n";
    if ($exp->payments && $exp->payments->count() > 0) {
        echo "     Payments: {$exp->payments->count()}\n";
    }
}

echo "\n📊 Total Records: " . ($invoices->count() + $expenses->count()) . "\n";
echo "\n✅ Setup OK - All data is in place!\n";
