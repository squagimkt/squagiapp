<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$q = '23';

echo "=== Testando query com q=23 ===\n\n";

try {
    $query = \App\Models\ServiceLogo::with([
        'service.company',
        'service.collaborator',
        'service.creator'
    ])
    ->whereHas('service', function ($subQuery) {
        $subQuery->where('type', 'logo');
    });

    // Apply search filter - mesma lógica do controller CORRIGIDA
    if (!empty($q)) {
        $query->where(function ($searchQuery) use ($q) {
            $searchQuery->whereHas('service', function ($subQuery) use ($q) {
                $subQuery->where('services.id', 'like', "%{$q}%");
            })
            ->orWhereHas('service.company', function ($subQuery) use ($q) {
                $subQuery->where('companies.name', 'like', "%{$q}%");
            })
            ->orWhereHas('service.collaborator', function ($subQuery) use ($q) {
                $subQuery->where('first_name', 'like', "%{$q}%")
                         ->orWhere('last_name', 'like', "%{$q}%");
            })
            ->orWhere('service_logos.id', 'like', "%{$q}%");
        });
    }

    $results = $query->get();
    
    echo "Results found: " . count($results) . "\n";
    foreach ($results as $result) {
        echo "  - ServiceLogo ID: " . $result->id . ", Service ID: " . $result->service_id . "\n";
    }

    echo "\n=== SQL Query ===\n";
    echo $query->toSql() . "\n";
    echo "Bindings: " . json_encode($query->getBindings()) . "\n";

} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . " Line: " . $e->getLine() . "\n";
}
