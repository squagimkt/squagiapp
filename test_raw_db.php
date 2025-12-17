#!/usr/bin/env php
<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

// Query raw do banco
$log = DB::table('activity_logs')
    ->where('model_type', 'User')
    ->orderBy('id', 'desc')
    ->first();

if (!$log) {
    echo "❌ No logs found\n";
    exit(1);
}

echo "\n========================================\n";
echo "📋 RAW DATABASE QUERY\n";
echo "========================================\n";
echo "Activity Log ID: {$log->id}\n";
echo "Model: {$log->model_type} (ID: {$log->model_id})\n";
echo "Action: {$log->action}\n";

// Query metadata
$metadata = DB::table('activity_log_metas')
    ->where('activity_log_id', $log->id)
    ->get();

echo "\n📦 METADATA in database: " . count($metadata) . " items\n";
foreach ($metadata as $meta) {
    echo "  ✓ {$meta->key}: {$meta->value}\n";
}

if (count($metadata) === 0) {
    echo "  ⚠️  NO METADATA FOUND IN DATABASE!\n";
}

echo "\n========================================\n";
