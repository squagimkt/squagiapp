<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Event;

$listeners = Event::getRawListeners();
$filtered = array_filter($listeners, fn($k) => strpos($k, 'Webhook') !== false || strpos($k, 'Estimate') !== false, ARRAY_FILTER_USE_KEY);

echo "=== Webhook and Estimate Listeners ===\n\n";
foreach ($filtered as $eventClass => $listenersArray) {
    echo "$eventClass:\n";
    foreach ($listenersArray as $listener) {
        if (is_string($listener)) {
            echo "  - $listener\n";
        } else if (is_array($listener)) {
            echo "  - " . implode('::', $listener) . "\n";
        } else if (is_object($listener)) {
            echo "  - " . get_class($listener) . "\n";
        } else {
            echo "  - " . json_encode($listener) . "\n";
        }
    }
}
