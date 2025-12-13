<?php
require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

use App\Models\Expense;

// Buscar despesas com pagamentos para teste
$expenses = Expense::with('payments')
    ->take(5)
    ->get();

echo "=== VALIDAÇÃO DE STATUS_LABEL ===\n\n";

foreach ($expenses as $expense) {
    $paidValue = $expense->payments ? $expense->payments->sum('value') : 0;
    
    // Simular o que o controller faz
    if ($expense->status === 'pending' && $paidValue > 0.01 && $paidValue < $expense->value) {
        $expense->status_label = 'partial';
    } else {
        $expense->status_label = $expense->status;
    }

    // Criar resource
    $resource = new \App\Http\Resources\ExpenseResource($expense);
    $array = $resource->toArray(request());
    
    echo "ID: {$expense->id}\n";
    echo "Nome: {$expense->name}\n";
    echo "Valor: R$ " . number_format($expense->value, 2, ',', '.') . "\n";
    echo "Pago: R$ " . number_format($paidValue, 2, ',', '.') . "\n";
    echo "Status DB: {$expense->status}\n";
    echo "Status Label (atributo): {$expense->status_label}\n";
    echo "Status Label (resource): {$array['status_label']}\n";
    echo "---\n\n";
}
?>
