<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$logs = \DB::table('activity_logs')->where('lead_id', 1)->latest('created_at')->limit(10)->get();

echo "=== Activity Logs for Lead 1 ===\n\n";
foreach ($logs as $log) {
    echo "[ID: {$log->id}] ";
    echo "{$log->action} | ";
    echo "Category: {$log->category} | ";
    echo "lead_id: {$log->lead_id} | ";
    echo "User: {$log->user_name} | ";
    echo "Description: {$log->description}\n";
    echo "Created: {$log->created_at}\n\n";
}

echo "Total logs for lead 1: " . \DB::table('activity_logs')->where('lead_id', 1)->count() . "\n";
