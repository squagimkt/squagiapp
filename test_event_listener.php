<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Event;

echo "=== LISTENERS REGISTRADOS ===\n\n";

// Obter todos os listeners do evento manager
$listeners = Event::getListeners(\App\Events\Webhooks\WebhookEvent::class);

echo "Listeners para WebhookEvent:\n";
if (empty($listeners)) {
    echo "  ❌ Nenhum listener registrado!\n";
} else {
    foreach ($listeners as $listener) {
        echo "  - " . (is_array($listener) ? implode('::', $listener) : get_class($listener)) . "\n";
    }
}

echo "\nTentando disparar um evento de teste...\n";

// Tentar disparar um evento
try {
    $invoice = \App\Models\Invoice::first();
    if (!$invoice) {
        echo "❌ Nenhuma fatura para teste\n";
        exit(1);
    }
    
    event(new \App\Events\Webhooks\InvoiceExpiring($invoice, 5));
    echo "✅ Evento disparado com sucesso\n";
    
    // Verificar logs
    $logs = \App\Models\WebhookLog::latest()->limit(1)->first();
    if ($logs) {
        echo "   Log criado: {$logs->event} - {$logs->status}\n";
    }
} catch (\Throwable $e) {
    echo "❌ Erro ao disparar evento: " . $e->getMessage() . "\n";
    echo "   " . $e->getFile() . ":" . $e->getLine() . "\n";
}
