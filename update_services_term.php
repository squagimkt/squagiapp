<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Service;

$services = Service::all();
$updated = 0;

foreach ($services as $service) {
    $service->update(['term' => $service->calculateTerm()]);
    $updated++;
}

echo "✅ {$updated} serviço(s) atualizado(s) com sucesso!\n";
