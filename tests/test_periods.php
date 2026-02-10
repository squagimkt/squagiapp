<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Carbon\Carbon;

// Test different periods to find which one returns 5
$companyId = 1;

echo "=== TESTING DIFFERENT PERIODS ===\n\n";

$periods = [
    'Last 30 days' => [Carbon::now()->subDays(30), Carbon::now()],
    'Last 90 days' => [Carbon::now()->subDays(90), Carbon::now()],
    'Last 365 days' => [Carbon::now()->subDays(365), Carbon::now()],
    'This year' => [Carbon::now()->startOfYear(), Carbon::now()],
    'All time' => [Carbon::parse('2000-01-01'), Carbon::now()],
    '2025-01-01 to 2026-01-31' => [Carbon::parse('2025-01-01'), Carbon::parse('2026-01-31')],
    'January 2026' => [Carbon::parse('2026-01-01'), Carbon::parse('2026-01-31')],
];

foreach ($periods as $label => $period) {
    [$start, $end] = $period;
    
    // Total Ativo = Masters only (no parent)
    $totalMasters = \App\Models\Invoice::query()
        ->where('company_id', $companyId)
        ->where('type', 'Assinatura')
        ->where('status', '!=', 'canceled')
        ->whereDate('date', '>=', $start)
        ->whereDate('date', '<=', $end)
        ->whereNull('parent_invoice_id')
        ->count();
    
    // Total all (including children)
    $totalAll = \App\Models\Invoice::query()
        ->where('company_id', $companyId)
        ->where('type', 'Assinatura')
        ->where('status', '!=', 'canceled')
        ->whereDate('date', '>=', $start)
        ->whereDate('date', '<=', $end)
        ->count();
    
    // Paid value
    $paidValue = \App\Models\Invoice::query()
        ->where('company_id', $companyId)
        ->where('type', 'Assinatura')
        ->where('status', 'paid')
        ->whereDate('date', '>=', $start)
        ->whereDate('date', '<=', $end)
        ->sum('total');
    
    // Paid count
    $paidCount = \App\Models\Invoice::query()
        ->where('company_id', $companyId)
        ->where('type', 'Assinatura')
        ->where('status', 'paid')
        ->whereDate('date', '>=', $start)
        ->whereDate('date', '<=', $end)
        ->count();
    
    // Cancelamento
    $cancelamento = \App\Models\Invoice::query()
        ->where('company_id', $companyId)
        ->where('type', 'Assinatura')
        ->where('status', 'canceled')
        ->whereDate('date', '>=', $start)
        ->whereDate('date', '<=', $end)
        ->count();
    
    $ticketMedio = $paidCount > 0 ? $paidValue / $paidCount : 0;
    
    echo "$label: " . $start->format('Y-m-d') . " to " . $end->format('Y-m-d') . "\n";
    echo "  Masters (total): $totalMasters\n";
    echo "  All (total): $totalAll\n";
    echo "  Paid Value: R$ " . number_format($paidValue, 2, ',', '.') . "\n";
    echo "  Paid Count: $paidCount\n";
    echo "  Ticket Médio: R$ " . number_format($ticketMedio, 2, ',', '.') . "\n";
    echo "  Cancelamento: $cancelamento\n";
    echo "\n";
}
