<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Event;
use App\Events\Webhooks\EstimateCreated;
use App\Models\Estimate;
use App\Models\WebhookLog;

echo "=== Testing Event Dispatch with Debugging ===\n\n";

// Get an estimate
$estimate = Estimate::first();
if (!$estimate) {
    echo "No estimate found.\n";
    exit;
}

echo "Estimate: ID {$estimate->id}\n";

// Check listeners BEFORE
$listeners = Event::getRawListeners();
echo "\nEstimateCreated listeners BEFORE dispatch: " . (isset($listeners[EstimateCreated::class]) ? count($listeners[EstimateCreated::class]) : 0) . "\n";
echo "WebhookEvent listeners BEFORE dispatch: " . (isset($listeners[\App\Events\Webhooks\WebhookEvent::class]) ? count($listeners[\App\Events\Webhooks\WebhookEvent::class]) : 0) . "\n";

// Check webhook count before
$webhookCountBefore = WebhookLog::count();
echo "\nWebhookLogs before: $webhookCountBefore\n";

// Fire event
echo "\nFiring EstimateCreated event...\n";
event(new EstimateCreated($estimate));

sleep(1);

// Check webhook count after
$webhookCountAfter = WebhookLog::count();
$newLogs = $webhookCountAfter - $webhookCountBefore;

echo "\nWebhookLogs after: $webhookCountAfter\n";
echo "New logs created: $newLogs\n";

if ($newLogs > 0) {
    echo "\n✅ SUCCESS!\n";
} else {
    echo "\n❌ FAILED!\n";
}

echo "\n";
