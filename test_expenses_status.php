<?php
require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

use App\Models\Expense;
use App\Enums\StatusEnum;

// Buscar despesas pendentes com pagamentos
$expenses = Expense::with('payments')
    ->where('status', StatusEnum::EXPENSE_PENDING)
    ->get();

echo "=== DESPESAS PENDENTES ===\n\n";

foreach ($expenses->take(5) as $expense) {
    $paidValue = $expense->payments ? $expense->payments->sum('value') : 0;
    $isPartial = $paidValue > 0.01 && $paidValue < $expense->value;
    $statusLabel = $isPartial ? 'partial' : $expense->status;
    
    echo "ID: {$expense->id}\n";
    echo "Nome: {$expense->name}\n";
    echo "Valor: R$ " . number_format($expense->value, 2, ',', '.') . "\n";
    echo "Pago: R$ " . number_format($paidValue, 2, ',', '.') . "\n";
    echo "Status DB: {$expense->status}\n";
    echo "Status Label: {$statusLabel}\n";
    echo "---\n\n";
}
?>
