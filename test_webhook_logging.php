<?php

/**
 * Script para testar o sistema de logging de webhooks com ActivityLog
 * Execute: php test_webhook_logging.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = \Illuminate\Http\Request::capture()
);

use App\Models\Webhook;
use App\Models\WebhookLog;
use App\Models\ActivityLog;

echo "\n=== TESTE DE LOGGING DE WEBHOOK ===\n\n";

// 1. Verificar se webhook existe
echo "1. Verificando webhook do sistema...\n";
$webhook = Webhook::where('name', 'Sistema')->first();

if (!$webhook) {
    echo "❌ Webhook não encontrado!\n";
    exit(1);
}

echo "✅ Webhook encontrado: {$webhook->name} (ID: {$webhook->id})\n\n";

// 2. Simular entrega bem-sucedida
echo "2. Simulando entrega bem-sucedida de webhook...\n";
$log = WebhookLog::create([
    'webhook_id' => $webhook->id,
    'event' => 'invoice.created',
    'event_type' => 'invoice.created',
    'payload' => ['test' => 'data'],
    'status' => 'pending',
    'attempt' => 1,
    'entity_type' => 'Invoice',
    'entity_id' => 1,
]);

echo "   Webhook Log ID: {$log->id}\n";

// Marcar como entregue
$log->markAsDelivered(200, ['status' => 'received']);
echo "✅ Webhook marcado como entregue\n\n";

// 3. Verificar se ActivityLog foi criado
echo "3. Verificando registros em ActivityLog...\n";
$activityLogs = ActivityLog::where('user_type', 'webhook')
    ->where('model_type', 'Webhook')
    ->orderBy('created_at', 'desc')
    ->limit(5)
    ->get();

if ($activityLogs->count() > 0) {
    echo "✅ Encontrados " . $activityLogs->count() . " registros de webhook em ActivityLog\n";
    echo "\nÚltimo registro:\n";
    $last = $activityLogs->first();
    echo "   Action: {$last->action}\n";
    echo "   Description: {$last->description}\n";
    echo "   Category: {$last->category}\n";
    echo "   Related Model: {$last->related_model_type} #{$last->related_model_id}\n";

    if ($last->meta->count() > 0) {
        echo "\n   Metadata:\n";
        foreach ($last->meta as $m) {
            echo "      - {$m->key}: {$m->value}\n";
        }
    }
} else {
    echo "❌ Nenhum registro encontrado em ActivityLog!\n";
}

echo "\n";

// 4. Simular falha
echo "4. Simulando falha de webhook...\n";
$log2 = WebhookLog::create([
    'webhook_id' => $webhook->id,
    'event' => 'invoice.updated',
    'event_type' => 'invoice.updated',
    'payload' => ['test' => 'data'],
    'status' => 'pending',
    'attempt' => 1,
    'entity_type' => 'Invoice',
    'entity_id' => 2,
]);

$log2->markAsFailed('Connection timeout', 500);
echo "✅ Webhook marcado como falhado\n\n";

// 5. Verificar se novo registro foi criado
echo "5. Verificando novo registro em ActivityLog...\n";
$failureLogs = ActivityLog::where('user_type', 'webhook')
    ->where('action', 'failed')
    ->orderBy('created_at', 'desc')
    ->limit(1)
    ->get();

if ($failureLogs->count() > 0) {
    echo "✅ Registro de falha criado com sucesso\n";
    $lastFailure = $failureLogs->first();
    echo "   Description: {$lastFailure->description}\n";

    if ($lastFailure->meta->count() > 0) {
        echo "   Metadata:\n";
        foreach ($lastFailure->meta as $m) {
            echo "      - {$m->key}: {$m->value}\n";
        }
    }
} else {
    echo "❌ Nenhum registro de falha encontrado!\n";
}

echo "\n=== TESTE CONCLUÍDO ===\n\n";
