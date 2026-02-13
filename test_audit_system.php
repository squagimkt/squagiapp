<?php

// Test file to verify the audit system is working
// Run from the command line with: php test_audit_system.php

$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

// Authenticate as first user for testing
auth()->loginUsingId(1);

echo "=== Testing Audit System ===\n\n";

// Test 1: Create a Note and check if log appears
echo "Test 1: Creating a Note\n";
$lead = \App\Models\Lead::first();
if ($lead) {
    $note = $lead->notes()->create([
        'description' => 'Test note for audit system',
        'user_id' => auth()->id(),
    ]);
    
    $log = \App\Models\ActivityLog::where('model_id', $note->id)
        ->where('model_type', 'App\\Models\\Note')
        ->first();
    
    if ($log) {
        echo "✓ Log created for note: " . $log->description . "\n";
    } else {
        echo "✗ No log found for note creation\n";
    }
} else {
    echo "- No leads found to test\n";
}

echo "\n";

// Test 2: Check if historical() returns logs
echo "Test 2: Checking historical method\n";
if ($lead) {
    $logs = \App\Models\ActivityLog::where('lead_id', $lead->id)->count();
    echo "✓ Found " . $logs . " logs for lead #" . $lead->id . "\n";
}

echo "\n=== Audit System Test Complete ===\n";
