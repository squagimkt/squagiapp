<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\ActivityLog;
use App\Models\User;

echo "=== TEST: Creating a new user with observer ===\n\n";

// Create a fake authentication context
$admin = User::find(1);
if ($admin) {
    auth()->login($admin);
    echo "Authenticated as: " . $admin->first_name . "\n\n";
} else {
    echo "ERROR: Could not find admin user\n";
    exit(1);
}

// Get count before
$logsBefore = ActivityLog::count();
echo "Activity logs before: " . $logsBefore . "\n";

// Create a new user
$newUser = User::create([
    'first_name' => 'Test',
    'last_name' => 'User',
    'email' => 'test' . uniqid() . '@example.com',
    'password' => bcrypt('password123'),
    'phone' => '1234567890',
]);

echo "Created user: " . $newUser->first_name . " (ID: " . $newUser->id . ")\n\n";

// Get count after
$logsAfter = ActivityLog::count();
echo "Activity logs after: " . $logsAfter . "\n";

if ($logsAfter > $logsBefore) {
    echo "✓ Log was created\n\n";
    
    // Get the latest log
    $latestLog = ActivityLog::latest()->first();
    echo "Latest log ID: " . $latestLog->id . "\n";
    echo "Model type: " . $latestLog->model_type . "\n";
    echo "Action: " . $latestLog->action . "\n";
    
    echo "\n=== META DATA ===\n";
    $meta = $latestLog->meta()->get();
    echo "Total meta records: " . count($meta) . "\n";
    if (count($meta) > 0) {
        foreach ($meta as $m) {
            echo "  ✓ {$m->key}: {$m->value}\n";
        }
    } else {
        echo "  ✗ NO METADATA STORED!\n";
    }
} else {
    echo "✗ No log was created!\n";
}

// Clean up
$newUser->delete();
echo "\nTest user deleted.\n";
