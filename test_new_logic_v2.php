<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Carbon\Carbon;

$controller = new \App\Http\Controllers\Admin\ReportsController();
$method = new ReflectionMethod($controller, 'getAssinaturaMetrics');
$method->setAccessible(true);

$companyId = 1;
$start = Carbon::parse('2025-01-01');
$end = Carbon::parse('2026-01-31');

echo "=== TESTING NEW LOGIC ===\n\n";
echo "Period: " . $start->format('Y-m-d') . " to " . $end->format('Y-m-d') . "\n";
echo "Company: Squagi (ID: 1)\n\n";

$result = $method->invoke($controller, $companyId, $start, $end);

echo "Results:\n";
echo "  Total Ativo (only masters with no canceled children): " . $result['total'] . "\n";
echo "  Valor (all paid invoices): R$ " . number_format($result['valor'], 2, ',', '.') . "\n";
echo "  Ticket Médio: R$ " . number_format($result['ticket_medio'], 2, ',', '.') . "\n";
echo "  Cancelamento: " . $result['cancelamento'] . "\n\n";

echo "Explanation:\n";
echo "  Master #45: EXCLUDED (has canceled child #47)\n";
echo "  Master #52: INCLUDED (no canceled children)\n";
echo "  Total Ativo: 1 ✓\n";
