<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== DEBUG WEBHOOK DISPATCH ===\n\n";

// Pegar um webhook
$webhook = \App\Models\Webhook::first();
if (!$webhook) {
    echo "❌ Nenhum webhook configurado\n";
    exit(1);
}

echo "Webhook encontrado:\n";
echo "  ID: {$webhook->id}\n";
echo "  URL: {$webhook->url}\n";
echo "  Status: {$webhook->status}\n";
echo "  Eventos: " . json_encode($webhook->events) . "\n\n";

// Pegar eventos
$events = \App\Models\WebhookEvent::whereIn('id', $webhook->events ?? [])->get();
echo "Eventos registrados:\n";
foreach ($events as $event) {
    echo "  - {$event->key} (ID: {$event->id})\n";
}

echo "\n=== TENTANDO ENVIAR WEBHOOK MANUALMENTE ===\n";

// Tentar chamar o dispatcher manualmente
$dispatcher = app(\App\Services\Webhooks\WebhookDispatcher::class);
$invoice = \App\Models\Invoice::first();

echo "Gerando payload para fatura #{$invoice->id}...\n";
$payload = $dispatcher::buildInvoiceExpiringPayload($invoice, 5);

echo "Payload gerado: " . (isset($payload['id']) ? 'SIM' : 'NÃO') . "\n";
if (isset($payload['expiring_alert'])) {
    echo "  - expiring_alert: " . json_encode($payload['expiring_alert']) . "\n";
}

echo "\nDispatchando webhook...\n";
$dispatcher->dispatch(
    eventKey: 'invoice.expiring',
    entityType: 'Invoice',
    entityId: $invoice->id,
    payload: $payload
);

// Verificar se log foi criado
$logs = \App\Models\WebhookLog::where('event', 'invoice.expiring')->latest()->first();
if ($logs) {
    echo "✅ Log criado: {$logs->event} - {$logs->status}\n";
} else {
    echo "❌ Nenhum log criado\n";
}
