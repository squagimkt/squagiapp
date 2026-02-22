<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Service;

$services = Service::with('logoDetails')->limit(5)->get();

echo "\n=== VERIFICAÇÃO DE PRAZOS DOS SERVIÇOS ===\n\n";

foreach ($services as $service) {
    $logoType = $service->logoDetails?->type;
    $term = $service->term;
    $daysLeft = $term ? now()->diffInDays($term) : null;
    
    echo "ID: {$service->id}\n";
    echo "  Logo Type: {$logoType}\n";
    echo "  Term: {$term}\n";
    echo "  Dias para vencer: {$daysLeft}\n";
    echo "  Esperado: " . ($logoType === 'Development' ? '7' : ($logoType === 'Vectorization' ? '2' : '?')) . " dias\n";
    echo "\n";
}

echo "Total de serviços: " . Service::count() . "\n";
