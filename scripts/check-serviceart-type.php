#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

$cols = DB::select("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'service_arts' AND COLUMN_NAME = 'type' AND TABLE_SCHEMA = 'squagi'");

if ($cols) {
    echo "Type in service_arts: " . $cols[0]->COLUMN_TYPE . "\n";
} else {
    echo "Column not found\n";
}
