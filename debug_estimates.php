<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Estimate;

$today = date('Y-m-d');
echo "Today: $today\n";
echo "---\n";

// ALL estimates
$all = Estimate::all();
echo "Total ALL: " . $all->count() . "\n";
foreach ($all as $e) {
    echo "  ID: {$e->id}, Status: {$e->status}, Duedate: {$e->duedate}\n";
}

echo "---\n";

// Filtered pending (not expired)
$pending = Estimate::where('status', 'pendente')
    ->where(function ($q) use ($today) {
        $q->whereNull('duedate')->orWhereRaw('DATE(duedate) >= ?', [$today]);
    })
    ->get();
echo "Pending (not expired): " . $pending->count() . "\n";
foreach ($pending as $e) {
    echo "  ID: {$e->id}, Duedate: {$e->duedate}\n";
}

echo "---\n";

// Expired
$expired = Estimate::where('status', 'pendente')
    ->whereNotNull('duedate')
    ->whereRaw('DATE(duedate) < ?', [$today])
    ->get();
echo "Expired: " . $expired->count() . "\n";
foreach ($expired as $e) {
    echo "  ID: {$e->id}, Duedate: {$e->duedate}\n";
}
