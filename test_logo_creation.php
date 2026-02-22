<?php

// Test logo creation issue
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';

$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Company;
use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\User;

try {
    // Get first company
    $company = Company::first();
    if (!$company) {
        echo "❌ No companies found!\n";
        exit(1);
    }
    echo "✅ Company found: " . $company->name . " (ID: " . $company->id . ")\n";

    // Get first user (authenticated user)
    $user = User::where('role', '!=', 'user')->first() ?? User::first();
    if (!$user) {
        echo "❌ No users found!\n";
        exit(1);
    }
    echo "✅ User found: " . $user->name . " (ID: " . $user->id . ")\n";

    // Try to create a service
    echo "\n📝 Creating service...\n";
    $service = Service::create([
        'company_id' => $company->id,
        'user_id' => $user->id,
        'collaborator_id' => null,
        'type' => 'logo',
        'status' => 'pending',
        'credits_spent' => 0,
    ]);
    echo "✅ Service created with ID: " . $service->id . "\n";

    // Try to create service logo
    echo "\n📝 Creating service logo...\n";
    $logo = ServiceLogo::create([
        'service_id' => $service->id,
        'type' => 'development',
        'status' => 'pending',
        'priority' => 'low',
        'logo_elements' => 'Test element',
        'products_description' => 'Test description',
        'long_term_goals' => null,
        'logo_reason' => null,
        'desired_feelings' => null,
        'main_competitors' => null,
        'competitors_differentials' => null,
        'target_audience' => null,
        'preferred_style' => null,
        'preferred_colors' => null,
        'colors_to_avoid' => null,
        'inspiring_logos' => null,
        'inspiring_logos_observations' => null,
        'typography_style' => null,
        'reference_file_path' => null,
    ]);
    echo "✅ ServiceLogo created with ID: " . $logo->id . "\n";
    echo "✅ All tests passed!\n";

} catch (\Throwable $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . " Line: " . $e->getLine() . "\n";
    echo "\nStack trace:\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
