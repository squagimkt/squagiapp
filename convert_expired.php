<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Estimate;

$today = date('Y-m-d');

// Update directly
$updated = Estimate::where('status', 'pending')
    ->whereNotNull('duedate')
    ->whereRaw('DATE(duedate) < ?', [$today])
    ->update(['status' => 'expired']);

echo "Updated $updated estimates to expired status\n";

// Verify
$expiredCount = Estimate::where('status', 'expired')->count();
$pendingCount = Estimate::where('status', 'pending')->count();
echo "\nFinal count:\n";
echo "  Expired: $expiredCount\n";
echo "  Pending: $pendingCount\n";

// Show all
$all = Estimate::all();
echo "\nAll estimates:\n";
foreach ($all as $e) {
    echo "  ID: {$e->id}, Status: {$e->status}, Duedate: {$e->duedate}\n";
}
