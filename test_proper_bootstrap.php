<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

// Explicitly call register and boot on service providers
$app->register(\App\Providers\EventServiceProvider::class);
$app->boot();

use Illuminate\Support\Facades\Event;
use App\Events\Webhooks\EstimateCreated;
use App\Models\Estimate;
use App\Models\WebhookLog;

echo "=== Testing Webhook Dispatch with Proper Bootstrap ===\n\n";

// Get an estimate
$estimate = Estimate::first();
if (!$estimate) {
    echo "No estimate found.\n";
    exit;
}

echo "Estimate: ID {$estimate->id}\n";

// Check listeners
$listeners = Event::getRawListeners();
echo "\nEstimateCreated listeners: " . (isset($listeners[EstimateCreated::class]) ? count($listeners[EstimateCreated::class]) : 0) . "\n";
foreach (array_keys($listeners) as $key) {
    if (strpos($key, 'Webhook') !== false || strpos($key, 'Estimate') !== false) {
        echo "  - $key\n";
    }
}

// Check webhook count
$webhookCountBefore = WebhookLog::count();
echo "\nWebhookLogs before: $webhookCountBefore\n";

echo "\nFiring EstimateCreated event...\n";
event(new EstimateCreated($estimate));

sleep(1);

$webhookCountAfter = WebhookLog::count();
$newLogs = $webhookCountAfter - $webhookCountBefore;

echo "\nWebhookLogs after: $webhookCountAfter\n";
echo "New logs created: $newLogs\n";

if ($newLogs > 0) {
    echo "\n✅ SUCCESS! Webhook dispatched!\n";
} else {
    echo "\n❌ FAILED!\n";
}

echo "\n";
