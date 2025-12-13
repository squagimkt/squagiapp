<?php
require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

use App\Models\Expense;

$expense = Expense::first();
echo "Type: " . $expense->type . "\n";
echo "Status: " . $expense->status . "\n";
?>
