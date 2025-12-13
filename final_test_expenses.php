<?php
require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

use App\Models\Expense;

// Simular o que o controller faz no index
$expenses = Expense::with('payments')
    ->take(50)
    ->get();

// Map expenses to add calculated status_label (como faz no ExpenseController.index)
$expenses->transform(function ($expense) {
    $paidValue = $expense->payments ? $expense->payments->sum('value') : 0;
    
    // Determine status_label: calculates 'partial' if partially paid
    $statusLabel = $expense->status;
    if ($statusLabel === 'pending' && $paidValue > 0.01 && $paidValue < $expense->value) {
        $statusLabel = 'partial';
    }
    $expense->status_label = $statusLabel;
    return $expense;
});

// Verificar a despesa com ID 46
$expense46 = $expenses->where('id', 46)->first();

if ($expense46) {
    echo "✅ VALIDAÇÃO DO EXPENSE ID 46\n\n";
    echo "Nome: {$expense46->name}\n";
    echo "Valor: R$ " . number_format($expense46->value, 2, ',', '.') . "\n";
    echo "Status DB: {$expense46->status}\n";
    echo "Status Label (atributo): {$expense46->status_label}\n";
    
    // Testar o resource
    $resource = new \App\Http\Resources\ExpenseResource($expense46);
    $array = $resource->toArray(request());
    echo "Status Label (resource): {$array['status_label']}\n\n";
    
    echo "✅ A despesa será exibida com status '{$array['status_label']}' na página de despesas.\n";
} else {
    echo "Despesa com ID 46 não encontrada.\n";
}
?>
