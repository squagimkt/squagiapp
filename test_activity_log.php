#!/usr/bin/env php
<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Usar isso para simular um usuário autenticado durante testes
// Vou apenas consultar o banco

use App\Models\ActivityLog;

// Pegar o último log criado
$log = ActivityLog::with(['meta', 'changes'])
    ->where('model_type', 'User')
    ->orderBy('id', 'desc')
    ->first();

if (!$log) {
    echo "❌ Nenhum log de User encontrado\n";
    exit(1);
}

echo "\n========================================\n";
echo "📋 ACTIVITY LOG DETAILS\n";
echo "========================================\n";
echo "ID: {$log->id}\n";
echo "Model Type: {$log->model_type}\n";
echo "Model ID: {$log->model_id}\n";
echo "Action: {$log->action}\n";
echo "Category: {$log->category}\n";
echo "Description: {$log->description}\n";

echo "\n📦 METADATA (" . count($log->meta) . " items):\n";
foreach ($log->meta as $meta) {
    echo "  ✓ {$meta->key}: {$meta->value}\n";
}

if (count($log->meta) === 0) {
    echo "  ⚠️  NO METADATA FOUND!\n";
}

echo "\n🔄 CHANGES (" . count($log->changes) . " items):\n";
foreach ($log->changes as $change) {
    echo "  ✓ {$change->field_name}: '{$change->old_value}' → '{$change->new_value}'\n";
}

if (count($log->changes) === 0) {
    echo "  ⚠️  NO CHANGES FOUND!\n";
}

echo "\n========================================\n";
