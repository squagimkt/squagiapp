<?php

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Company;
use Illuminate\Support\Facades\Route;

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "DEBUG: Verificar rota e empresa\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

// Check if company with ID 2 exists
$company = Company::find(2);

if ($company) {
    echo "✓ Empresa encontrada:\n";
    echo "  ID: {$company->id}\n";
    echo "  Nome: {$company->name}\n";
    echo "  Documento: {$company->document}\n\n";
} else {
    echo "✗ Empresa com ID 2 NÃO encontrada\n";
    echo "  Listando empresas:\n";
    $companies = Company::all();
    foreach ($companies as $c) {
        echo "  - ID: {$c->id}, Nome: {$c->name}\n";
    }
    echo "\n";
}

// Check if route exists
$routes = Route::getRoutes();
$found = false;

echo "Procurando rota 'admin.companies.keys.create'...\n";
foreach ($routes as $route) {
    if ($route->getName() === 'admin.companies.keys.create') {
        echo "✓ Rota encontrada!\n";
        echo "  Nome: {$route->getName()}\n";
        echo "  URI: {$route->uri()}\n";
        echo "  Controller: {$route->getActionName()}\n";
        $found = true;
        break;
    }
}

if (!$found) {
    echo "✗ Rota NÃO encontrada\n";
    echo "\nRotas disponíveis que contêm 'keys':\n";
    foreach ($routes as $route) {
        if (strpos($route->uri(), 'keys') !== false) {
            echo "  - {$route->getName()} ({$route->uri()})\n";
        }
    }
}

echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
