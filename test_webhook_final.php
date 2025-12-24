<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\Estimate;
use App\Models\WebhookLog;
use Illuminate\Http\Request;

echo "=== Testing Webhook Event Dispatch with Proper Bootstrap ===\n\n";

// Get webhook count before
$webhookCountBefore = WebhookLog::count();
echo "WebhookLogs before: $webhookCountBefore\n";

// Create test estimate via code (simulating store method)
DB::beginTransaction();
try {
    echo "\nCreating estimate via code...\n";
    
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
    
    DB::commit();
    
} catch (\Throwable $e) {
    DB::rollBack();
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}

// Check webhook count after
sleep(1);
$webhookCountAfter = WebhookLog::count();
$newLogs = $webhookCountAfter - $webhookCountBefore;

echo "\nWebhookLogs after: $webhookCountAfter\n";
echo "New logs created: $newLogs\n";

if ($newLogs > 0) {
    echo "\n✅ SUCCESS! Webhook was dispatched!\n";
    
    $latestLog = WebhookLog::latest('id')->first();
    echo "\nLatest webhook log:\n";
    echo "  - ID: {$latestLog->id}\n";
    echo "  - Event: {$latestLog->event}\n";
    echo "  - Status: {$latestLog->status}\n";
    echo "  - Created: {$latestLog->created_at}\n";
} else {
    echo "\n❌ STILL FAILING! Webhook was NOT dispatched.\n";
}

echo "\n";
