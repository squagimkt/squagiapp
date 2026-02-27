<?php

use App\Models\Service;
use App\Models\ServiceLogo;

echo "=== Verificando últimos 5 serviços criados ===\n\n";

$services = Service::latest()->take(5)->get();

foreach ($services as $service) {
    $service->load('logoDetails');
    
    echo "ID: {$service->id} | ";
    echo "Tipo: {$service->type} | ";
    echo "Logo Type: " . ($service->logoDetails ? $service->logoDetails->type : 'N/A') . " | ";
    echo "Term: " . ($service->term ? $service->term->format('d/m/Y') : 'NULL') . "\n";
}

echo "\n=== Serviços SEM termo ===\n";

$withoutTerm = Service::whereNull('term')->where('type', 'logo')->latest()->take(10)->get();

foreach ($withoutTerm as $service) {
    $service->load('logoDetails');
    
    echo "ID: {$service->id} | ";
    echo "Logo Type: " . ($service->logoDetails ? $service->logoDetails->type : 'N/A') . " | ";
    echo "Criado em: " . $service->created_at->format('d/m/Y H:i:s') . "\n";
}

echo "\nTotal sem termo: " . $withoutTerm->count() . "\n";
