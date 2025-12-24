<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Estimate;

// Hack into the trait to add debugging
$originalBootMethod = Estimate::class;

// Check if boot method is being called
echo "=== Debug: Checking if Estimate boot method is being called ===\n\n";

// Get current observers
$observers = [];
$reflection = new ReflectionClass(Estimate::class);
$observersProperty = null;

foreach ($reflection->getProperties() as $prop) {
    if ($prop->getName() === '_observables' || strpos($prop->getName(), 'observers') !== false) {
        echo "Found property: {$prop->getName()}\n";
    }
}

echo "\n--- Creating an estimate and monitoring events ---\n";

// Create manually and monitor
DB::beginTransaction();
try {
    $estimate = Estimate::create([
        'company_id' => 1,
        'user_company_id' => 1,
        'status' => 'pending',
        'hash' => bin2hex(random_bytes(12)),
        'subtotal' => 100,
        'total_tax' => 10,
        'total' => 110,
        'date' => now(),
        'duedate' => now()->addDays(7),
    ]);
    
    echo "✅ Estimate created: ID {$estimate->id}\n";
    
    // Check if it has observers
    $class = new ReflectionClass($estimate);
    echo "\nEstimate observers checking:\n";
    
    // Laravel stores observers in protected properties
    // Let's check _observables
    $usesObservables = method_exists(Estimate::class, 'getObservableEvents');
    echo "  - Has getObservableEvents method: " . ($usesObservables ? 'YES' : 'NO') . "\n";
    
    if ($usesObservables) {
        $observableEvents = $estimate->getObservableEvents();
        echo "  - Observable events: " . implode(', ', $observableEvents) . "\n";
    }
    
    // Check if dispatchesEvents trait is loaded
    $traits = class_uses_recursive(Estimate::class);
    echo "\n  - Model traits:\n";
    foreach (array_keys($traits) as $trait) {
        echo "    • " . class_basename($trait) . "\n";
    }
    
    DB::commit();
    
    // Now check the recent log
    $latestLog = \App\Models\WebhookLog::latest('id')->first();
    echo "\n  - Latest WebhookLog in database:\n";
    echo "    • ID: {$latestLog->id}\n";
    echo "    • Event: {$latestLog->event}\n";
    echo "    • Created: {$latestLog->created_at}\n";
    
} catch (\Throwable $e) {
    DB::rollBack();
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo $e->getFile() . " line " . $e->getLine() . "\n";
}

echo "\n";
