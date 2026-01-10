<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Carbon\Carbon;

$controller = new \App\Http\Controllers\Admin\ReportsController();
$method = new ReflectionMethod($controller, 'getAssinaturaMetrics');
$method->setAccessible(true);

$start = Carbon::parse('2025-01-01');
$end = Carbon::parse('2026-01-31');

echo "=== FINAL TEST: ALL SCENARIOS ===\n\n";

// Test 1: System Report (all companies)
echo "1. SYSTEM REPORT (all companies)\n";
$result_system = $method->invoke($controller, null, $start, $end);
echo "   Total Ativo: " . $result_system['total'] . "\n";
echo "   Valor: R$ " . number_format($result_system['valor'], 2, ',', '.') . "\n";
echo "   Ticket Médio: R$ " . number_format($result_system['ticket_medio'], 2, ',', '.') . "\n";
echo "   Cancelamento: " . $result_system['cancelamento'] . "\n\n";

// Test 2: Company 1 (Squagi)
echo "2. COMPANY 1 (Squagi)\n";
$result_c1 = $method->invoke($controller, 1, $start, $end);
echo "   Total Ativo: " . $result_c1['total'] . "\n";
echo "   Valor: R$ " . number_format($result_c1['valor'], 2, ',', '.') . "\n";
echo "   Ticket Médio: R$ " . number_format($result_c1['ticket_medio'], 2, ',', '.') . "\n";
echo "   Cancelamento: " . $result_c1['cancelamento'] . "\n\n";

// Test 3: Company 2 (Leo)
echo "3. COMPANY 2 (Leo)\n";
$result_c2 = $method->invoke($controller, 2, $start, $end);
echo "   Total Ativo: " . $result_c2['total'] . "\n";
echo "   Valor: R$ " . number_format($result_c2['valor'], 2, ',', '.') . "\n";
echo "   Ticket Médio: R$ " . number_format($result_c2['ticket_medio'], 2, ',', '.') . "\n";
echo "   Cancelamento: " . $result_c2['cancelamento'] . "\n\n";

echo "=== BREAKDOWN ===\n";
echo "Master #45 (Squagi): EXCLUDED (has canceled child #47)\n";
echo "Master #52 (Squagi): INCLUDED (no canceled children)\n";
echo "Total Squagi Active: 1\n\n";

echo "Masters at Company 2 (Leo):\n";
$leo_masters = \App\Models\Invoice::query()
    ->where('company_id', 2)
    ->where('type', 'Assinatura')
    ->where('status', '!=', 'canceled')
    ->whereNull('parent_invoice_id')
    ->whereDoesntHave('childInvoices', function ($q) {
        $q->where('status', 'canceled');
    })
    ->get();

$leo_masters->each(function($m) {
    echo "  Master #{$m->id}: INCLUDED (no canceled children)\n";
});

echo "\nTotal Leo Active: " . $leo_masters->count() . "\n";
echo "Grand Total (All Companies): " . ($result_c1['total'] + $result_c2['total']) . " (should match system report)\n";
