<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Service;

echo "\n=== DIAGNÓSTICO COMPLETO DE PRAZOS ===\n\n";

// Pegar todos os serviços com seus detalhes
$services = Service::with('logoDetails')->orderByDesc('created_at')->limit(10)->get();

echo "Verificando os últimos 10 serviços:\n\n";

foreach ($services as $service) {
    $logoType = $service->logoDetails?->type ? strtolower($service->logoDetails->type) : 'N/A';
    $term = $service->term ? $service->term->format('dd/mm/yyyy - H:i') : 'SEM PRAZO';
    $typeMatch = '';
    
    if ($logoType === 'development') {
        $typeMatch = ' ✅ (D+7)';
    } elseif ($logoType === 'vectorization') {
        $typeMatch = ' ✅ (D+2)';
    }
    
    echo "ID {$service->id}: Type={$logoType}{$typeMatch} | Prazo={$term}\n";
}

echo "\n";
