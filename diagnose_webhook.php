<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$kernel->handle(\Illuminate\Http\Request::capture());

echo "\n=== DIAGNÓSTICO: POR QUE O WEBHOOK NÃO FOI ENVIADO? ===\n\n";

// 1. Verificar se há logs recentes
$recentLogs = \App\Models\WebhookLog::where('created_at', '>', now()->subMinutes(15))->get();

echo "📊 Logs dos últimos 15 minutos: {$recentLogs->count()}\n";

if ($recentLogs->count() > 0) {
    echo "\nRecentes:\n";
    foreach($recentLogs as $log) {
        echo "  - {$log->created_at->format('H:i:s')} {$log->event} ({$log->status})\n";
    }
} else {
    echo "   ❌ Nenhum log recente - o evento pode não ter disparado!\n\n";
}

// 2. Verificar se Estimate e Invoice têm o trait
echo "\n📋 Verificando Models:\n";

$invoiceUses = class_uses(\App\Models\Invoice::class);
echo "  Invoice usa DispatchesWebhookEvents: " . (isset($invoiceUses['App\Traits\DispatchesWebhookEvents']) ? '✅' : '❌') . "\n";

$estimateUses = class_uses(\App\Models\Estimate::class);
echo "  Estimate usa DispatchesWebhookEvents: " . (isset($estimateUses['App\Traits\DispatchesWebhookEvents']) ? '✅' : '❌') . "\n";

// 3. Verificar Laravel logs
echo "\n📝 Verificando Laravel logs:\n";

$logFile = storage_path('logs/laravel.log');
if (file_exists($logFile)) {
    $content = file_get_contents($logFile);
    
    // Contar linha sde webhook
    $webhookLines = substr_count($content, 'webhook');
    $dispatchLines = substr_count($content, 'dispatch');
    
    echo "  Log file: {$logFile}\n";
    echo "  Menções de 'webhook': {$webhookLines}\n";
    echo "  Menções de 'dispatch': {$dispatchLines}\n";
    
    // Mostrar últimas 20 linhas
    $lines = array_reverse(array_filter(explode("\n", $content)));
    
    echo "\n  Últimas linhas do log:\n";
    $count = 0;
    foreach($lines as $line) {
        if ($count >= 20 || empty(trim($line))) continue;
        if (stripos($line, 'webhook') !== false || stripos($line, 'dispatch') !== false || stripos($line, 'event') !== false) {
            $short = substr($line, 0, 150);
            echo "    {$short}\n";
            $count++;
        }
    }
} else {
    echo "  ❌ Log file não encontrado\n";
}

// 4. Recomendações
echo "\n\n🔧 RECOMENDAÇÕES:\n";

if ($recentLogs->count() === 0) {
    echo "1. O evento NÃO disparou. Possíveis causas:\n";
    echo "   a) Model não tem o trait DispatchesWebhookEvents\n";
    echo "   b) Evento não está sendo disparado no Observer\n";
    echo "   c) Database foi resetada (execute: php artisan db:seed)\n";
    echo "\n   → Tente criar novo orçamento/fatura e verifique novamente\n";
} else {
    echo "1. Webhooks estão sendo disparados! ✅\n";
    echo "2. Se não chegam no n8n, problema pode ser:\n";
    echo "   a) URL do webhook está incorreta\n";
    echo "   b) n8n está offline ou com erro\n";
    echo "   c) n8n não está aceitando o payload\n";
    echo "\n   → Vá em /admin/webhooks e clique em 'Teste Rápido' para confirmar\n";
}

echo "\n";
