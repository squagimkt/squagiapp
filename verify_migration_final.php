<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

echo "=== Verifying Leads Table Structure ===\n\n";

// Check if columns exist
$columns = DB::select('DESCRIBE leads');

echo "Leads Table Columns:\n";
echo str_repeat("-", 80) . "\n";

foreach ($columns as $col) {
    echo sprintf("%-30s | %-20s | Null: %-5s | Default: %-15s\n", 
        $col->Field, 
        $col->Type, 
        $col->Null, 
        $col->Default ?? 'NULL'
    );
}

echo "\n" . str_repeat("-", 80) . "\n";

// Check for specific columns
echo "\n=== Critical Column Checks ===\n";
echo "✓ 'converted' exists: " . (Schema::hasColumn('leads', 'converted') ? 'YES' : 'NO') . "\n";
echo "✗ 'full_data_filled' exists: " . (Schema::hasColumn('leads', 'full_data_filled') ? 'YES (ERROR!)' : 'NO ✓') . "\n";
echo "✗ 'accepted_at' exists: " . (Schema::hasColumn('leads', 'accepted_at') ? 'YES (ERROR!)' : 'NO ✓') . "\n";
echo "✗ 'converted_at' exists: " . (Schema::hasColumn('leads', 'converted_at') ? 'YES (ERROR!)' : 'NO ✓') . "\n";

echo "\n=== Model Verification ===\n";
$lead = new \App\Models\Lead();
echo "Lead Model Fillable: " . implode(', ', $lead->getFillable()) . "\n";
echo "Lead Model Casts: " . json_encode(array_keys($lead->getCasts()), JSON_PRETTY_PRINT) . "\n";

// Check reminders table
echo "\n\n=== Verifying Reminders Table Structure ===\n";
$reminders = DB::select('DESCRIBE reminders');
echo "Reminders Table Columns:\n";
echo str_repeat("-", 80) . "\n";

foreach ($reminders as $col) {
    echo sprintf("%-30s | %-20s | Null: %-5s\n", 
        $col->Field, 
        $col->Type, 
        $col->Null
    );
}

echo "\n✓ 'sent' exists: " . (Schema::hasColumn('reminders', 'sent') ? 'YES' : 'NO') . "\n";

echo "\n✅ MIGRATION VERIFICATION COMPLETE!\n";
