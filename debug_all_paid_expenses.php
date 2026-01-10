<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Expense;

$paidExpenses = Expense::where('status', 'paid')->get();
echo "Total de despesas com status='paid': " . $paidExpenses->count() . "\n";
foreach ($paidExpenses as $exp) {
    echo "  - ID: {$exp->id}, Company: {$exp->company_id}, Valor: {$exp->value}\n";
}
