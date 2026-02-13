<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$tables = ['users', 'leads', 'lead_sources', 'lead_stages'];
echo "Database Verification:\n";
echo "======================\n";

foreach($tables as $table) {
    if (Schema::hasTable($table)) {
        $count = DB::table($table)->count();
        echo "$table: $count records\n";
    } else {
        echo "$table: TABLE NOT FOUND\n";
    }
}

// Check if leads table has lead_cost column
echo "\nColumn Verification:\n";
echo "====================\n";
if (Schema::hasTable('leads')) {
    if (Schema::hasColumn('leads', 'lead_cost')) {
        echo "✓ lead_cost column exists in leads table\n";
    } else {
        echo "✗ lead_cost column NOT FOUND in leads table\n";
    }
}
?>
