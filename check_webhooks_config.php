<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Webhook;
use App\Models\WebhookEvent;
use App\Models\WebhookLog;

echo "=== VERIFICAÇÃO DE WEBHOOKS CONFIGURADOS ===\n\n";

$webhooks = Webhook::all();
echo "Total de webhooks: " . count($webhooks) . "\n\n";

foreach ($webhooks as $webhook) {
    echo "Webhook ID #{$webhook->id}:\n";
    echo "  URL: {$webhook->url}\n";
    echo "  Status: {$webhook->status}\n";
    echo "  Eventos inscritos: " . json_encode($webhook->events) . "\n";
    echo "  Eventos no BD:\n";
    
    // Pegar os eventos
    $events = WebhookEvent::whereIn('id', $webhook->events ?? [])->get();
    foreach ($events as $event) {
        echo "    - {$event->key} ({$event->name})\n";
    }
    echo "\n";
}

echo "=== EVENTOS DISPONÍVEIS ===\n";
$events = WebhookEvent::all();
foreach ($events as $event) {
    echo "  - {$event->key} ({$event->name})\n";
}

echo "\n=== LOGS RECENTES ===\n";
$logs = WebhookLog::orderBy('created_at', 'desc')->limit(5)->get();
foreach ($logs as $log) {
    echo "  - {$log->event} ({$log->status}) criado em {$log->created_at}\n";
}
