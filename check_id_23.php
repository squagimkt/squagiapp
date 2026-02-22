<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Verificando registros com ID 23 ===\n\n";

// Procurar em service_logos
$logoWithId23 = \App\Models\ServiceLogo::find(23);
echo "ServiceLogo com ID 23: " . ($logoWithId23 ? "ENCONTRADO (service_id: " . $logoWithId23->service_id . ")" : "NÃO ENCONTRADO") . "\n";

// Procurar em services
$serviceWithId23 = \App\Models\Service::find(23);
echo "Service com ID 23: " . ($serviceWithId23 ? "ENCONTRADO" : "NÃO ENCONTRADO") . "\n";

// Procurar ServiceLogo que referencia Service 23
$logoForService23 = \App\Models\ServiceLogo::where('service_id', 23)->first();
echo "ServiceLogo que referencia Service 23: " . ($logoForService23 ? "ENCONTRADO (ID: " . $logoForService23->id . ")" : "NÃO ENCONTRADO") . "\n";

echo "\n=== Total de registros ===\n";
echo "Total de ServiceLogos: " . \App\Models\ServiceLogo::count() . "\n";
echo "Total de Services (tipo logo): " . \App\Models\Service::where('type', 'logo')->count() . "\n";
