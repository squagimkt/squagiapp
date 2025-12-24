<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Deletar webhook antigo
\App\Models\Webhook::find(1)?->delete();
echo "✅ Webhook antigo deletado\n";

// Criar novo webhook com chaves corretas
$webhook = \App\Models\Webhook::create([
    'name' => 'Webhook de Teste - Expiring',
    'url' => 'https://webhook.site/12345678-1234-1234-1234-123456789012',
    'secret' => \Illuminate\Support\Str::random(32),
    'status' => 'active',
    'events' => ['invoice.expiring', 'estimate.expiring'],
]);

echo "✅ Novo webhook criado com sucesso!\n";
echo "   ID: {$webhook->id}\n";
echo "   Eventos: " . json_encode($webhook->events) . "\n";
