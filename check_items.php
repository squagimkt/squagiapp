<?php

// Test script to check if estimate items exist
require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Http\Kernel::class)->handle(
    $request = \Illuminate\Http\Request::capture()
);

use App\Models\Estimate;

// Get ALL estimates with items
$estimates = Estimate::with('estimateItems')->get();

echo "===== TOTAL ESTIMATES: " . $estimates->count() . " =====\n\n";

foreach ($estimates as $estimate) {
    echo "Estimate ID: {$estimate->id}\n";
    echo "  Type: {$estimate->type}\n";
    echo "  Items Count: {$estimate->estimateItems->count()}\n";
    
    if ($estimate->estimateItems->count() > 0) {
        foreach ($estimate->estimateItems as $item) {
            echo "    - {$item->name} | Unit: {$item->unit} | Value: {$item->value}\n";
        }
    }
    echo "\n";
}

