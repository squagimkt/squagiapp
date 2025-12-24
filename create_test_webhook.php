<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Webhook;
use App\Models\WebhookEvent;

echo "=== CRIANDO WEBHOOK DE TESTE ===\n\n";

// Pegar os IDs dos eventos de expiring
$invoiceExpiringEvent = WebhookEvent::where('key', 'invoice.expiring')->first();
$estimateExpiringEvent = WebhookEvent::where('key', 'estimate.expiring')->first();

if (!$invoiceExpiringEvent || !$estimateExpiringEvent) {
    echo "❌ Eventos de expiring não encontrados\n";
    exit(1);
}

// Criar um webhook de teste
$webhook = Webhook::create([
    'name' => 'Webhook de Teste - Expiring',
    'url' => 'https://webhook.site/12345678-1234-1234-1234-123456789012',
    'secret' => \Illuminate\Support\Str::random(32),
    'status' => 'active',
    'events' => ['invoice.expiring', 'estimate.expiring'],
]);

echo "✅ Webhook criado com sucesso!\n";
echo "   ID: {$webhook->id}\n";
echo "   URL: {$webhook->url}\n";
echo "   Eventos: invoice.expiring, estimate.expiring\n";
