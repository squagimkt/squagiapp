<?php

use Illuminate\Support\Facades\Schema;

require 'bootstrap/app.php';

$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Check asaas table columns
echo "=== ASAAS TABLE COLUMNS ===\n";
if (Schema::hasTable('asaas')) {
    $columns = Schema::getColumnListing('asaas');
    foreach ($columns as $col) {
        echo "- $col\n";
    }
    echo "lead_id exists: " . (in_array('lead_id', $columns) ? "YES" : "NO") . "\n";
} else {
    echo "Table 'asaas' does not exist\n";
}

echo "\n=== MERCADOPAGO TABLE COLUMNS ===\n";
if (Schema::hasTable('mercadopago')) {
    $columns = Schema::getColumnListing('mercadopago');
    foreach ($columns as $col) {
        echo "- $col\n";
    }
    echo "lead_id exists: " . (in_array('lead_id', $columns) ? "YES" : "NO") . "\n";
} else {
    echo "Table 'mercadopago' does not exist\n";
}
