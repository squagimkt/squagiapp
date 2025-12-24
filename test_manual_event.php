<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Events\Webhooks\EstimateCreated;
use App\Models\Estimate;

echo "=== Testing Event Dispatch Directly ===\n\n";

// Get an estimate
$estimate = Estimate::first();
if (!$estimate) {
    echo "No estimate found. Creating one...\n";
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
}

echo "Using estimate ID: {$estimate->id}\n\n";

// Check before
$webhookCountBefore = \App\Models\WebhookLog::count();
echo "WebhookLogs before: $webhookCountBefore\n";

// Fire the event manually
echo "Firing EstimateCreated event manually...\n";
event(new EstimateCreated($estimate));

// Check after
sleep(1);
$webhookCountAfter = \App\Models\WebhookLog::count();
$newLogs = $webhookCountAfter - $webhookCountBefore;

echo "\nWebhookLogs after: $webhookCountAfter\n";
echo "New logs created: $newLogs\n";

if ($newLogs > 0) {
    echo "\n✅ Manual event dispatch works!\n";
} else {
    echo "\n❌ Manual event dispatch also fails!\n";
}

echo "\n";
