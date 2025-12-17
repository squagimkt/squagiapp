#!/usr/bin/env php
<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

// Pegar o último log de User criado
$log = DB::table('activity_logs')
    ->where('model_type', 'User')
    ->orderBy('id', 'desc')
    ->first();

if (!$log) {
    echo "❌ Nenhum log encontrado\n";
    exit(1);
}

echo "📋 Activity Log ID: {$log->id}\n";
echo "Model Type: {$log->model_type}\n";
echo "Model ID: {$log->model_id}\n";
echo "Action: {$log->action}\n\n";

// Verificar metadados no banco
$metas = DB::table('activity_log_meta')
    ->where('activity_log_id', $log->id)
    ->get();

echo "📦 Metadados encontrados no banco: " . count($metas) . "\n";
foreach ($metas as $meta) {
    echo "  ✓ {$meta->key}: {$meta->value}\n";
}

if (count($metas) === 0) {
    echo "  ❌ NENHUM METADADO ENCONTRADO NO BANCO!\n";
}
