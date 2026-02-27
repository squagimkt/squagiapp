<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$logs = DB::table('webhook_logs')
    ->select('id', 'event_type', 'created_at')
    ->orderBy('id', 'desc')
    ->limit(6)
    ->get();

echo "\n=== VERIFICAR EVENT_TYPE NOS LOGS ===\n\n";
foreach ($logs as $log) {
    echo sprintf("ID: %d | Event Type: %-20s | Created: %s\n", 
        $log->id, 
        $log->event_type, 
        $log->created_at
    );
}
echo "\n";
