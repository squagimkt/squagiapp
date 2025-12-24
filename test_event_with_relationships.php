<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\Estimate;

echo "=== Testing Event with Lazy Loading ===\n\n";

// Get an estimate with items/lead loaded
$estimate = Estimate::with('items', 'lead')->first();
if (!$estimate) {
    echo "No estimate found.\n";
    exit;
}

echo "Estimate ID: {$estimate->id}\n";
echo "Has items: " . $estimate->items->count() . "\n";
echo "Has lead: " . ($estimate->lead ? 'YES' : 'NO') . "\n\n";

// Check webhook count before
$webhookCountBefore = \App\Models\WebhookLog::count();
echo "WebhookLogs before: $webhookCountBefore\n";

// Fire event manually
echo "\nFiring EstimateCreated event...\n";
event(new \App\Events\Webhooks\EstimateCreated($estimate));

sleep(1);

// Check webhook count after
$webhookCountAfter = \App\Models\WebhookLog::count();
$newLogs = $webhookCountAfter - $webhookCountBefore;

echo "\nWebhookLogs after: $webhookCountAfter\n";
echo "New logs created: $newLogs\n";

if ($newLogs > 0) {
    echo "\n✅ Event dispatch works with pre-loaded relationships!\n";
} else {
    echo "\n❌ Event dispatch still fails.\n";
}

echo "\n";
