<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Jobs\UpdateExpiredEstimates;
use App\Models\Estimate;

$today = date('Y-m-d');

// Find pending estimates with expired dates
$expired = Estimate::where('status', 'pendente')
    ->whereNotNull('duedate')
    ->whereRaw('DATE(duedate) < ?', [$today])
    ->get();

echo "Found " . $expired->count() . " expired estimates\n";
foreach ($expired as $e) {
    echo "  ID: {$e->id}, Duedate: {$e->duedate}\n";
}

// Execute the job
echo "\nConverting to expired status...\n";
UpdateExpiredEstimates::dispatch();
echo "Job dispatched!\n";

// Verify
$expiredCount = Estimate::where('status', 'expirado')->count();
$pendingCount = Estimate::where('status', 'pendente')->count();
echo "\nAfter conversion:\n";
echo "  Expired: $expiredCount\n";
echo "  Pending: $pendingCount\n";
