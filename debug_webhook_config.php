<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$kernel->handle(\Illuminate\Http\Request::capture());

echo "\n=== WEBHOOK CONFIGURATION DEBUG ===\n\n";

$webhook = \App\Models\Webhook::first();

if (!$webhook) {
    echo "❌ Nenhum webhook encontrado!\n";
    exit;
}

echo "Webhook ID: {$webhook->id}\n";
echo "Nome: {$webhook->name}\n";
echo "URL: " . ($webhook->url ?: "❌ VAZIO") . "\n";
echo "Status: {$webhook->status}\n";
echo "Eventos inscritos: " . json_encode($webhook->events ?? []) . "\n";
echo "Max Retries: {$webhook->max_retries}\n";

echo "\n=== EVENTOS DISPONÍVEIS ===\n";
$events = \App\Models\WebhookEvent::all();
if ($events->count() > 0) {
    foreach($events as $e) {
        echo "  ✓ {$e->key}\n";
    }
} else {
    echo "❌ Nenhum evento configurado! Rode: php artisan db:seed --class=WebhookEventSeeder\n";
}

echo "\n=== DIAGNÓSTICO ===\n";
if (empty($webhook->url)) {
    echo "❌ PROBLEMA: URL do webhook está vazia\n   → Acesse /admin/webhooks e configure a URL\n";
}

if ($webhook->status !== 'active') {
    echo "❌ PROBLEMA: Webhook está com status '{$webhook->status}'\n   → Acesse /admin/webhooks e ative\n";
}

if (empty($webhook->events)) {
    echo "❌ PROBLEMA: Webhook não está inscrito em nenhum evento\n   → Acesse /admin/webhooks e selecione eventos\n";
} else {
    echo "✅ Webhook está inscrito em: " . implode(', ', $webhook->events) . "\n";
}

if ($webhook->url && $webhook->status === 'active' && !empty($webhook->events)) {
    echo "\n✅ WEBHOOK ESTÁ CONFIGURADO CORRETAMENTE!\n";
    echo "   Próximo teste: Crie um orçamento ou fatura novo\n";
    echo "   Verifique /admin/logs para ver se foi registrado\n";
}

echo "\n";
