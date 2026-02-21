<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Service;

try {
    echo "=== Testing Services Data ===\n\n";
    
    // Test 1: Count services
    $count = Service::count();
    echo "Total services in DB: $count\n\n";
    
    // Test 2: Count services with type='logo'
    $logoCount = Service::where('type', 'logo')->count();
    echo "Services with type='logo': $logoCount\n\n";
    
    // Test 3: Get first service with all relations
    $service = Service::with(['company', 'collaborator', 'creator'])
        ->where('type', 'logo')
        ->first();
    
    if ($service) {
        echo "Found service:\n";
        echo "  ID: " . $service->id . "\n";
        echo "  Status: " . $service->status . "\n";
        echo "  Type: " . $service->type . "\n";
        echo "  Company: " . ($service->company?->name ?? 'NULL') . "\n";
        echo "  Created At: " . $service->created_at . "\n";
    } else {
        echo "❌ No service found\n";
    }
    
    echo "\n✅ Test completed!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
