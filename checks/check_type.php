<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$inv = \App\Models\Invoice::find(28);
echo "Fatura ID 28 type: " . $inv->type . "\n";
