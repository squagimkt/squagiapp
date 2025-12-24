<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Event;
use App\Events\Webhooks\EstimateCreated;

echo "=== Checking Event Listeners ===\n\n";

// Get the raw listeners
$listeners = Event::getRawListeners();

echo "Total event listeners registered: " . count($listeners) . "\n\n";

// Look for EstimateCreated
echo "Looking for EstimateCreated listeners...\n";
if (isset($listeners[EstimateCreated::class])) {
    echo "✅ EstimateCreated::class listeners found:\n";
    foreach ($listeners[EstimateCreated::class] as $listener) {
        echo "  - " . (is_string($listener) ? $listener : (is_array($listener) ? implode('::', $listener) : get_class($listener))) . "\n";
    }
} else {
    echo "❌ No listeners registered for EstimateCreated::class\n";
}

echo "\n";
echo "Available listener keys:\n";
foreach (array_keys($listeners) as $key) {
    if (strpos($key, 'Estimate') !== false || strpos($key, 'Webhook') !== false) {
        echo "  - $key\n";
    }
}

echo "\n";
