<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\ActivityLog;

echo "=== DEBUGGING ACTIVITY LOG DISPLAY ===\n\n";

// Get the most recent User operation
$userLog = ActivityLog::where('model_type', 'User')
    ->whereIn('action', ['created', 'updated', 'deleted'])
    ->latest()
    ->first();

if ($userLog) {
    echo "Found User Operation - ID: " . $userLog->id . "\n";
    echo "Action: " . $userLog->action . "\n";
    echo "Category: " . $userLog->category . "\n";
    echo "Model Type: " . $userLog->model_type . "\n";
    echo "Model ID: " . $userLog->model_id . "\n";
    
    echo "\n=== META DATA ===\n";
    $meta = $userLog->meta()->get();
    echo "Total meta records: " . count($meta) . "\n";
    foreach ($meta as $m) {
        echo "  - {$m->key}: {$m->value}\n";
    }
    
    echo "\n=== CHANGES ===\n";
    $changes = $userLog->changes()->get();
    echo "Total change records: " . count($changes) . "\n";
    foreach ($changes as $c) {
        echo "  - {$c->field_name}: {$c->old_value} -> {$c->new_value}\n";
    }
    
    echo "\n=== USER RELATIONSHIP ===\n";
    if ($userLog->user) {
        echo "User found: " . $userLog->user->first_name . " " . $userLog->user->last_name . "\n";
    } else {
        echo "No user found\n";
    }
} else {
    echo "No User operation logs found!\n";
    
    echo "\n=== SHOWING ALL LOGS ===\n";
    $allLogs = ActivityLog::latest()->limit(5)->get();
    foreach ($allLogs as $log) {
        echo "- ID: {$log->id}, Type: {$log->model_type}, Action: {$log->action}, Category: {$log->category}\n";
    }
}
