<?php
// Temporary script to fix migration by removing problematic index operations

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Delete the migration batch entry to skip this migration
\Illuminate\Support\Facades\DB::table('migrations')
    ->where('migration', '2025_12_15_181148_add_indexes_for_performance')
    ->delete();

echo "✅ Migration entry removed\n";
