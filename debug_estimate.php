<?php
require 'vendor/autoload.php';
require 'bootstrap/app.php';

use App\Models\Estimate;

$estimate = Estimate::with(['estimateItems'])->first();

if ($estimate) {
    echo "Estimate ID: {$estimate->id}\n";
    echo "Items Count: {$estimate->estimateItems()->count()}\n";
    echo "Items: " . json_encode($estimate->estimateItems->toArray(), JSON_PRETTY_PRINT) . "\n";
} else {
    echo "No estimate found\n";
}
