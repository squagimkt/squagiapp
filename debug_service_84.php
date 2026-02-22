<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Service;

$service = Service::find(84);

if (!$service) {
    echo "❌ Serviço 84 não encontrado\n";
    exit;
}

echo "\n=== DIAGNÓSTICO DO SERVIÇO 84 ===\n\n";

echo "ID: {$service->id}\n";
echo "Type (service): {$service->type}\n";
echo "Term (atual): {$service->term}\n";
echo "Created: {$service->created_at}\n";

echo "\n--- Logo Details ---\n";

$logoDetails = $service->logoDetails;
if ($logoDetails) {
    echo "Encontrado: SIM\n";
    echo "ID: {$logoDetails->id}\n";
    echo "Type (logo): {$logoDetails->type}\n";
} else {
    echo "Encontrado: NÃO\n";
}

echo "\n--- Calculando Prazo Manualmente ---\n";

$calculatedTerm = $service->calculateTerm();
echo "Prazo calculado: {$calculatedTerm}\n";
echo "Tipo: " . gettype($calculatedTerm) . "\n";

if (is_object($calculatedTerm)) {
    echo "Valor final: " . $calculatedTerm->format('Y-m-d H:i:s') . "\n";
}

echo "\n--- Atualizando ---\n";

$service->update(['term' => $calculatedTerm]);
$service->refresh();

echo "Termo após atualização: {$service->term}\n";

echo "\n✅ Pronto!\n\n";
