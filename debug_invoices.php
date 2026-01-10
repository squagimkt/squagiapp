<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Invoice;

echo "=== FATURA 6 (ASSINATURA - Orçamento 4) ===\n";
$inv6 = Invoice::find(6);
if ($inv6) {
    echo "ID: {$inv6->id}\n";
    echo "Type: {$inv6->type}\n";
    echo "Cycle: {$inv6->cycle_number}\n";
    echo "Infinite Recurrence: " . ($inv6->infinite_recurrence ? "SIM" : "NÃO") . "\n";
    echo "Total Cycles: {$inv6->total_cycles}\n";
    echo "Parent ID: {$inv6->parent_invoice_id}\n";
    echo "Total: R$ " . number_format($inv6->total, 2, ',', '.') . "\n";
    echo "Items: " . $inv6->items()->count() . "\n";
}

echo "\n=== FATURA 7 (PARCELAMENTO - Orçamento 3, CICLO 1) ===\n";
$inv7 = Invoice::find(7);
if ($inv7) {
    echo "ID: {$inv7->id}\n";
    echo "Type: {$inv7->type}\n";
    echo "Cycle: {$inv7->cycle_number}\n";
    echo "Infinite Recurrence: " . ($inv7->infinite_recurrence ? "SIM" : "NÃO") . "\n";
    echo "Total Cycles: {$inv7->total_cycles}\n";
    echo "Parent ID: {$inv7->parent_invoice_id}\n";
    echo "Total: R$ " . number_format($inv7->total, 2, ',', '.') . "\n";
    echo "Items: " . $inv7->items()->count() . "\n";
    
    $children = $inv7->childInvoices()->get();
    echo "\nFATURAS FILHAS (CICLOS ADICIONAIS):\n";
    foreach ($children as $child) {
        echo "  - ID {$child->id}: Ciclo {$child->cycle_number}, Vencimento {$child->duedate}\n";
    }
}

echo "\n=== TODAS AS FATURAS DO PARCELAMENTO ===\n";
$parcelamentos = Invoice::where('type', 'Parcelamento')->orderBy('cycle_number')->get();
foreach ($parcelamentos as $inv) {
    echo "ID {$inv->id}: Ciclo {$inv->cycle_number}, Parent {$inv->parent_invoice_id}, Vencimento {$inv->duedate}\n";
}
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Carbon\Carbon;

$startDate = Carbon::now()->startOfYear();
$endDate = Carbon::now()->endOfDay();

// Ver detalhes das faturas
$invoices = \App\Models\Invoice::whereDate('created_at', '>=', $startDate)
    ->whereDate('created_at', '<=', $endDate)
    ->with('company')
    ->orderBy('created_at', 'DESC')
    ->get();

echo "=== Faturas de {$startDate->format('Y-m-d')} até {$endDate->format('Y-m-d')} ===\n";
echo "Total: " . $invoices->count() . " faturas\n\n";

$totalFaturado = 0;
foreach ($invoices as $invoice) {
    echo "ID: {$invoice->id} | Data: {$invoice->created_at->format('d/m/Y')} | Company: " . ($invoice->company?->name ?? 'N/A') . " | Total: R$ " . number_format($invoice->total, 2, ',', '.') . "\n";
    $totalFaturado += $invoice->total;
}

echo "\nTotal Faturado: R$ " . number_format($totalFaturado, 2, ',', '.') . "\n";

// Total recebido
$totalRecebido = \App\Models\InvoicePayment::whereDate('date', '>=', $startDate)
    ->whereDate('date', '<=', $endDate)
    ->sum('value');

echo "Total Recebido: R$ " . number_format($totalRecebido, 2, ',', '.') . "\n";
echo "Pendente: R$ " . number_format($totalFaturado - $totalRecebido, 2, ',', '.') . "\n";





