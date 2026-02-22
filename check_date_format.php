<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Service;

$service = Service::find(87);

if (!$service) {
    echo "❌ Serviço não encontrado\n";
    exit;
}

echo "\n=== VERIFICAÇÃO DE FORMATO DE DATA ===\n\n";

echo "ID: {$service->id}\n";
echo "Term (raw): " . var_export($service->term, true) . "\n";
echo "Term (string): " . (string)$service->term . "\n";
echo "Term (tipo): " . gettype($service->term) . "\n";

if ($service->term) {
    echo "\nFormatações possíveis:\n";
    echo "  Y-m-d H:i:s: " . $service->term->format('Y-m-d H:i:s') . "\n";
    echo "  d/m/Y: " . $service->term->format('d/m/Y') . "\n";
    echo "  d/m/y: " . $service->term->format('d/m/y') . "\n";
}

echo "\n";
