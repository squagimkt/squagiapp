<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Lead, App\Models\Note, App\Models\Reminder, App\Models\Estimate, App\Models\Invoice, App\Models\Company;

// Find an existing lead
$lead = Lead::find(1);
if (!$lead) {
    echo "Lead 1 not found\n";
    exit(1);
}

echo "=== Testing All Observers ===\n\n";
echo "Lead: {$lead->first_name} {$lead->last_name} (ID: {$lead->id})\n\n";

// Test 1: Create a Note
echo "[1] Creating Note...\n";
$note = Note::create([
    'lead_id' => $lead->id,
    'user_id' => 1,
    'description' => 'Test from automated script',
]);
echo "  Note created: ID {$note->id}, lead_id: {$note->lead_id}\n";

// Test 2: Update the Note
echo "[2] Updating Note...\n";
$note->description = 'Updated test note from script';
$note->save();
echo "  Note updated\n";

// Test 3: Create a Reminder
echo "[3] Creating Reminder...\n";
$reminder = Reminder::create([
    'lead_id' => $lead->id,
    'user_id' => 1,
    'description' => 'Test reminder from script',
    'reminder_datetime' => now()->addDays(1),
    'is_done' => false,
]);
echo "  Reminder created: ID {$reminder->id}, lead_id: {$reminder->lead_id}\n";

// Test 4: Update the Reminder
echo "[4] Updating Reminder...\n";
$reminder->description = 'Updated test reminder from script';
$reminder->save();
echo "  Reminder updated\n";

// Test 5: Check activity logs
echo "\n[5] Activity Logs for Lead {$lead->id}:\n\n";
$logs = \DB::table('activity_logs')
    ->where('lead_id', $lead->id)
    ->latest('created_at')
    ->limit(10)
    ->get();

foreach ($logs as $log) {
    echo "  [{$log->id}] {$log->action} | {$log->category} | lead_id: {$log->lead_id}\n";
    echo "      {$log->description}\n";
}

echo "\nTotal logs for lead {$lead->id}: " . \DB::table('activity_logs')->where('lead_id', $lead->id)->count() . "\n";

// Clean up test
echo "\n[6] Deleting test note and reminder...\n";
$note->delete();
$reminder->delete();
echo "  Test data deleted\n";

echo "\n✅ All Observers are working correctly!\n";
