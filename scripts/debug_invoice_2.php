<?php

$basePath = __DIR__ . '/..';
require $basePath . '/bootstrap/app.php';

$app = require_once $basePath . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Invoice;

// Investigar fatura #2
$invoice = Invoice::find(2);

if (!$invoice) {
    echo "❌ Fatura #2 não encontrada\n";
    exit(1);
}

echo "\n=== INFORMAÇÕES DA FATURA #2 ===\n";
echo "ID: {$invoice->id}\n";
echo "Parent Invoice ID: {$invoice->parent_invoice_id}\n";
echo "Cycle Number: {$invoice->cycle_number}\n";
echo "Is Recurring: {$invoice->is_recurring}\n";
echo "Infinite Recurrence: {$invoice->infinite_recurrence}\n";
echo "Recurrence Period: {$invoice->recurrence_period}\n";
echo "Total Cycles: {$invoice->total_cycles}\n";
echo "Status: {$invoice->status}\n";
echo "Due Date: {$invoice->duedate}\n";

if ($invoice->parent_invoice_id) {
    echo "\n=== É UMA FATURA FILHA ===\n";
    $parent = $invoice->parent_invoice;
    echo "Parent ID: {$parent->id}\n";
    echo "Parent Is Recurring: {$parent->is_recurring}\n";
    echo "Parent Infinite Recurrence: {$parent->infinite_recurrence}\n";
    echo "Parent Total Cycles: {$parent->total_cycles}\n";
    
    $childCount = $parent->childInvoices()->count();
    echo "Total de faturas filhas: {$childCount}\n";
    
    echo "\nFaturas filhas:\n";
    foreach ($parent->childInvoices as $child) {
        echo "  - ID: {$child->id}, Cycle: {$child->cycle_number}, Due: {$child->duedate}\n";
    }
} else {
    echo "\n=== É UMA FATURA MESTRE ===\n";
    $childCount = $invoice->childInvoices()->count();
    echo "Total de faturas filhas: {$childCount}\n";
    
    if ($childCount > 0) {
        echo "\nFaturas filhas:\n";
        foreach ($invoice->childInvoices as $child) {
            echo "  - ID: {$child->id}, Cycle: {$child->cycle_number}, Due: {$child->duedate}\n";
        }
    }
}

echo "\n=== VERIFICANDO PAGAMENTOS ===\n";
$payments = $invoice->payments()->get();
echo "Total de pagamentos: {$payments->count()}\n";
foreach ($payments as $payment) {
    echo "  - Valor: {$payment->value}, Data: {$payment->date}\n";
}

echo "\n";
