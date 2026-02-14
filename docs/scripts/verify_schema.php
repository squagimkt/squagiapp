<?php
// Quick verification script
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Schema;

// Check columns
$hasConverted = Schema::hasColumn('leads', 'converted');
$hasFullDataFilled = Schema::hasColumn('leads', 'full_data_filled');
$hasAcceptedAt = Schema::hasColumn('leads', 'accepted_at');
$hasConvertedAt = Schema::hasColumn('leads', 'converted_at');
$remindersHasSent = Schema::hasColumn('reminders', 'sent');

echo "LEADS TABLE:\n";
echo "✓ converted: " . ($hasConverted ? "YES ✓\n" : "NO ✗\n");
echo "✗ full_data_filled: " . ($hasFullDataFilled ? "YES ✗\n" : "NO ✓\n");
echo "✗ accepted_at: " . ($hasAcceptedAt ? "YES ✗\n" : "NO ✓\n");
echo "✗ converted_at: " . ($hasConvertedAt ? "YES ✗\n" : "NO ✓\n");
echo "\nREMINDERS TABLE:\n";
echo "✓ sent: " . ($remindersHasSent ? "YES ✓\n" : "NO ✗\n");

if ($hasConverted && !$hasFullDataFilled && !$hasAcceptedAt && !$hasConvertedAt && $remindersHasSent) {
    echo "\n✅ ALL MIGRATIONS VERIFIED! Schema is correct!\n";
} else {
    echo "\n❌ Schema mismatch detected!\n";
}
