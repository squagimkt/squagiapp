<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$kernel->handle(\Illuminate\Http\Request::capture());

echo "\n=== ÚLTIMOS 20 WEBHOOK LOGS ===\n\n";

$total = \App\Models\WebhookLog::count();
echo "Total de logs: {$total}\n\n";

$logs = \App\Models\WebhookLog::orderBy('created_at', 'desc')->limit(20)->get();

if ($logs->count() > 0) {
    foreach($logs as $log) {
        $icon = match($log->status) {
            'delivered' => '✅',
            'failed' => '❌',
            'retrying' => '🔄',
            default => '⚪'
        };
        
        $date = $log->created_at->format('Y-m-d H:i:s');
        $event = $log->event;
        $status = $log->status;
        $attempt = $log->attempt ?? 1;
        
        echo "{$icon} [{$date}] {$event} (Tentativa {$attempt}): {$status}\n";
        
        if ($log->error) {
            echo "   Erro: " . substr($log->error, 0, 100) . "\n";
        }
    }
} else {
    echo "❌ Nenhum log de webhook encontrado!\n";
    echo "Isso significa que nenhum webhook foi disparado/enviado ainda.\n";
    echo "Crie um orçamento ou fatura novo para testar.\n";
}

echo "\n=== ACTIVITY LOG COM WEBHOOKS ===\n\n";

$activityLogs = \App\Models\ActivityLog::where('user_type', 'webhook')->orderBy('created_at', 'desc')->limit(10)->get();

echo "Logs de webhook em ActivityLog: " . \App\Models\ActivityLog::where('user_type', 'webhook')->count() . "\n\n";

if ($activityLogs->count() > 0) {
    foreach($activityLogs as $log) {
        $date = $log->created_at->format('Y-m-d H:i:s');
        $action = $log->action;
        $description = substr($log->description, 0, 80);
        echo "{$date} - {$action}: {$description}\n";
    }
} else {
    echo "Nenhum registro de webhook em ActivityLog ainda.\n";
}

echo "\n";
