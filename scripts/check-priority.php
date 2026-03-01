#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

$cols = DB::select("SELECT COLUMN_NAME, COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'service_arts' AND TABLE_SCHEMA = 'squagi' AND COLUMN_NAME = 'priority'");

if ($cols) {
    echo "Priority column: " . $cols[0]->COLUMN_TYPE . "\n";
} else {
    echo "Column not found\n";
}
