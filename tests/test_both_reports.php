<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Carbon\Carbon;

// Simulate what the index() method in ReportsController does
$companyId = null; // System report
$startDate = Carbon::parse('2025-01-01');
$endDate = Carbon::parse('2026-01-31');

$controller = new \App\Http\Controllers\Admin\ReportsController();

// Use reflection to call private method
$method = new ReflectionMethod($controller, 'getAssinaturaMetrics');
$method->setAccessible(true);

// Test both: system report (null) and company report (1)
echo "=== SYSTEM REPORT (all companies) ===\n";
$result_system = $method->invoke($controller, null, $startDate, $endDate);
echo "Total Ativo: " . $result_system['total'] . "\n";
echo "Valor: R$ " . number_format($result_system['valor'], 2, ',', '.') . "\n";
echo "Ticket Médio: R$ " . number_format($result_system['ticket_medio'], 2, ',', '.') . "\n";
echo "Cancelamento: " . $result_system['cancelamento'] . "\n\n";

echo "=== COMPANY 1 REPORT ===\n";
$result_company1 = $method->invoke($controller, 1, $startDate, $endDate);
echo "Total Ativo: " . $result_company1['total'] . "\n";
echo "Valor: R$ " . number_format($result_company1['valor'], 2, ',', '.') . "\n";
echo "Ticket Médio: R$ " . number_format($result_company1['ticket_medio'], 2, ',', '.') . "\n";
echo "Cancelamento: " . $result_company1['cancelamento'] . "\n";
