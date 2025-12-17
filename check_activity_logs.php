<?php
// Este script verifica os dados dos activity logs
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\ActivityLog;

// Pegar o último log de criação de usuário
$latestLog = ActivityLog::where('model_type', 'User')
    ->where('action', 'created')
    ->orderBy('created_at', 'desc')
    ->first();

if (!$latestLog) {
    echo "❌ Nenhum log de criação de usuário encontrado!\n";
    exit(1);
}

echo "✅ Log encontrado:\n";
echo "ID: {$latestLog->id}\n";
echo "Model Type: {$latestLog->model_type}\n";
echo "Model ID: {$latestLog->model_id}\n";
echo "Action: {$latestLog->action}\n";
echo "Category: {$latestLog->category}\n";
echo "\n📋 Metadados:\n";

$metaItems = $latestLog->meta()->get();
echo "Total de meta items: " . $metaItems->count() . "\n";

foreach ($metaItems as $meta) {
    echo "  - {$meta->key}: {$meta->value}\n";
}

if ($metaItems->count() === 0) {
    echo "  ❌ NENHUM METADADO ENCONTRADO!\n";
}

echo "\n🔄 Changes:\n";
$changes = $latestLog->changes()->get();
echo "Total de changes: " . $changes->count() . "\n";

foreach ($changes as $change) {
    echo "  - {$change->field_name}: {$change->old_value} → {$change->new_value}\n";
}
