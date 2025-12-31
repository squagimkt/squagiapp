<?php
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





