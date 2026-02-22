<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Service;

echo "\n=== ATUALIZANDO SERVIÇOS SEM PRAZO ===\n\n";

// Serviços que não têm prazo
$servicesWithoutTerm = Service::whereNull('term')->orWhere('term', '')->get();

echo "Encontrados: {$servicesWithoutTerm->count()} serviços sem prazo\n\n";

foreach ($servicesWithoutTerm as $service) {
    $service->load('logoDetails');
    $type = strtolower($service->logoDetails?->type);
    
    $term = $service->calculateTerm();
    $service->update(['term' => $term]);
    
    echo "✅ ID {$service->id} ({$type}): Prazo atualizado para " . $term->format('d/m/Y') . "\n";
}

echo "\n✅ Atualização concluída!\n\n";
