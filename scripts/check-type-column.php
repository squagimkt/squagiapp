#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

$cols = DB::select("SELECT COLUMN_NAME, COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'services' AND TABLE_SCHEMA = 'squagi' AND COLUMN_NAME = 'type'");

if ($cols) {
    echo "Type column: " . $cols[0]->COLUMN_TYPE . "\n";
} else {
    echo "Column not found\n";
}
