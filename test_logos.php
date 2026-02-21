<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\ServiceLogo;

$logos = ServiceLogo::with([
    'service.company',
    'service.collaborator',
    'service.creator'
])->limit(2)->get();

echo "Service Logos:\n\n";
foreach ($logos as $logo) {
    echo "ServiceLogo ID: " . $logo->id . "\n";
    echo "Service ID: " . $logo->service_id . "\n";
    echo "Status: " . $logo->status . "\n";
    echo "Priority: " . $logo->priority . "\n";
    echo "Company: " . ($logo->service?->company?->name ?? 'null') . "\n";
    echo "Collaborator: " . ($logo->service?->collaborator?->name ?? 'null') . "\n";
    echo "Created: " . $logo->created_at . "\n";
    echo "---\n";
}
