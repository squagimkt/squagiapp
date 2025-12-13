<?php
require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

use App\Models\Expense;

// Buscar a despesa que criamos
$expense = Expense::find(46)->load(['payments', 'category', 'user', 'company']);

// Calcular status_label como faz no controller
$paidValue = $expense->payments ? $expense->payments->sum('value') : 0;
if ($expense->status === 'pending' && $paidValue > 0.01 && $paidValue < $expense->value) {
    $expense->status_label = 'partial';
} else {
    $expense->status_label = $expense->status;
}

// Criar resource
$resource = new \App\Http\Resources\ExpenseResource($expense);
$array = $resource->toArray(request());

echo "Status: " . $array['status'] . "\n";
echo "Status Label: " . $array['status_label'] . "\n";
?>
