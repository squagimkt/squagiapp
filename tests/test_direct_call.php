<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Carbon\Carbon;

// Create controller instance
$controller = new \App\Http\Controllers\Admin\ReportsController();

// Use reflection to call private method
$method = new ReflectionMethod($controller, 'getAssinaturaMetrics');
$method->setAccessible(true);

$companyId = 1;
$startDate = Carbon::parse('2025-01-01');
$endDate = Carbon::parse('2026-01-31');

echo "=== CALLING getAssinaturaMetrics() directly ===\n\n";
echo "Period: " . $startDate->format('Y-m-d') . " to " . $endDate->format('Y-m-d') . "\n";
echo "Company ID: " . $companyId . "\n\n";

$result = $method->invoke($controller, $companyId, $startDate, $endDate);

echo "Result:\n";
echo "  Total Ativo: " . $result['total'] . "\n";
echo "  Valor: R$ " . number_format($result['valor'], 2, ',', '.') . "\n";
echo "  Ticket Médio: R$ " . number_format($result['ticket_medio'], 2, ',', '.') . "\n";
echo "  Cancelamento: " . $result['cancelamento'] . "\n";
