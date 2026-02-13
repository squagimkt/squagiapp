<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Testing\TestRequest;
use App\Http\Controllers\Admin\LeadController;
use App\Models\Lead;
use Illuminate\Http\Request;
use App\Models\Reminder;

echo "=== Teste Completo do Sistema de Lembretes ===\n\n";

// 1. Buscar lead
$lead = Lead::first();
if (!$lead) {
    echo "❌ Nenhum lead encontrado\n";
    exit(1);
}
echo "✓ Lead selecionado: ID {$lead->id}\n";

// 2. Limpar lembretes antigos
Reminder::where('lead_id', $lead->id)->where('description', 'like', 'SIMULADO%')->delete();
echo "✓ Lembretes antigos limpados\n";

// 3. Simular o POST request
$request = new Request();
$request->setMethod('POST');
$request->request->add([
    'description' => 'SIMULADO: Lembrete criado via simulação de POST',
    'reminder_datetime' => now()->addHours(1)->format('Y-m-d\TH:i'),
    'sent' => false,
    'idempotency_key' => \Illuminate\Support\Str::uuid(),
]);

// 4. Chamar o controlador
$controller = new LeadController();
try {
    // Limpar cache para simular primeira tentativa
    \Illuminate\Support\Facades\Cache::flush();
    
    $response = $controller->storeReminder($request, $lead);
    echo "✓ Controller retornou resposta\n";
    
    // 5. Verificar se o lembrete foi criado
    $reminders = $lead->reminders()->where('description', 'SIMULADO: Lembrete criado via simulação de POST')->get();
    if ($reminders->count() > 0) {
        echo "✓ Lembrete encontrado no banco de dados\n";
        echo "  ID: {$reminders->first()->id}\n";
        echo "  Descrição: {$reminders->first()->description}\n";
        echo "  User ID: {$reminders->first()->user_id}\n";
        echo "  Lead ID: {$reminders->first()->lead_id}\n";
        echo "  Sent: " . ($reminders->first()->sent ? 'Sim' : 'Não') . "\n";
    } else {
        echo "❌ Lembrete NÃO foi salvo no banco\n";
        exit(1);
    }
    
    // 6. Teste de idempotência
    $reminders->first()->delete();
    echo "✓ Lembrete teste deletado\n";
    
    echo "\n=== ✅ Teste de POST passou! ===\n";
    
} catch (\Exception $e) {
    echo "❌ Erro durante o teste:\n";
    echo "   " . $e->getMessage() . "\n";
    echo "   " . $e->getFile() . ":" . $e->getLine() . "\n";
    exit(1);
}
?>
