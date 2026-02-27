<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$logo = \App\Models\ServiceLogo::with('service')->first();
if ($logo) {
    echo "ServiceLogo ID: " . $logo->id . "\n";
    echo "Service ID (FK): " . $logo->service_id . "\n";
    echo "Service->ID: " . $logo->service->id . "\n";
    echo "\nAll ServiceLogo columns:\n";
    print_r($logo->getAttributes());
} else {
    echo "No service logos found\n";
}
