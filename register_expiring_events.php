<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\WebhookEvent;

try {
    // Tentar criar os eventos
    $invoice = WebhookEvent::updateOrCreate(
        ['key' => 'invoice.expiring'],
        [
            'name' => 'Fatura Vencendo',
            'description' => 'Disparado diariamente às 10h para faturas que venceram ou vencerão nos próximos 7 dias',
            'entity_type' => 'Invoice',
            'action' => 'status_changed',
            'is_active' => true,
        ]
    );
    
    $estimate = WebhookEvent::updateOrCreate(
        ['key' => 'estimate.expiring'],
        [
            'name' => 'Orçamento Vencendo',
            'description' => 'Disparado diariamente às 10h para orçamentos que vencerão hoje ou nos próximos 7 dias',
            'entity_type' => 'Estimate',
            'action' => 'status_changed',
            'is_active' => true,
        ]
    );
    
    echo "✅ Eventos de webhook registrados com sucesso!\n";
    echo "   - invoice.expiring\n";
    echo "   - estimate.expiring\n";
} catch (\Exception $e) {
    echo "❌ Erro ao registrar eventos: " . $e->getMessage() . "\n";
    exit(1);
}
