<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Service;

echo "\n=== RESUMO DOS PRAZOS ===\n\n";

$services = Service::with('logoDetails')->get();

$development = [];
$vectorization = [];
$noLogo = [];

foreach ($services as $service) {
    $logoType = strtolower($service->logoDetails?->type);
    
    if ($logoType === 'development') {
        $development[] = [
            'id' => $service->id,
            'term' => $service->term,
            'dias' => now()->diffInDays($service->term, absolute: false)
        ];
    } elseif ($logoType === 'vectorization') {
        $vectorization[] = [
            'id' => $service->id,
            'term' => $service->term,
            'dias' => now()->diffInDays($service->term, absolute: false)
        ];
    } else {
        $noLogo[] = $service->id;
    }
}

echo "📌 DEVELOPMENT (D+7):\n";
echo "   Total: " . count($development) . " serviços\n";
if (count($development) > 0) {
    $avgDias = array_sum(array_column($development, 'dias')) / count($development);
    echo "   Dias médios: " . round($avgDias, 1) . "\n";
    echo "   Exemplo: ID " . $development[0]['id'] . " vence em " . $development[0]['dias'] . " dias (" . $development[0]['term'] . ")\n";
}

echo "\n📌 VECTORIZATION (D+2):\n";
echo "   Total: " . count($vectorization) . " serviços\n";
if (count($vectorization) > 0) {
    $avgDias = array_sum(array_column($vectorization, 'dias')) / count($vectorization);
    echo "   Dias médios: " . round($avgDias, 1) . "\n";
    echo "   Exemplo: ID " . $vectorization[0]['id'] . " vence em " . $vectorization[0]['dias'] . " dias (" . $vectorization[0]['term'] . ")\n";
}

echo "\n⚠️  SEM LOGO DETAILS: " . count($noLogo) . " serviços (IDs: " . implode(', ', $noLogo) . ")\n";

echo "\n✅ Total de serviços atualizados: " . Service::count() . "\n\n";
