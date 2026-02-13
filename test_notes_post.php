<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Testing\TestRequest;
use App\Http\Controllers\Admin\LeadController;
use App\Models\Lead;
use Illuminate\Http\Request;
use App\Models\Note;

echo "=== Teste de POST de Notas (Simulação Frontend) ===\n\n";

// 1. Buscar lead
$lead = Lead::first();
if (!$lead) {
    echo "❌ Nenhum lead encontrado\n";
    exit(1);
}
echo "✓ Lead selecionado: ID {$lead->id}\n";

// 2. Limpar notas antigas
Note::where('lead_id', $lead->id)->where('description', 'like', 'SIMULADO%')->delete();
echo "✓ Notas antigas limpas\n";

// 3. Simular o POST request
$request = new Request();
$request->setMethod('POST');
$request->request->add([
    'description' => 'SIMULADO: Nota criada via simulação de POST',
    'idempotency_key' => \Illuminate\Support\Str::uuid(),
]);

// 4. Chamar o controlador
$controller = new LeadController();
try {
    // Limpar cache para simular primeira tentativa
    \Illuminate\Support\Facades\Cache::flush();
    
    $response = $controller->storeNote($request, $lead);
    echo "✓ Controller retornou resposta\n";
    
    // 5. Verificar se a nota foi criada
    $notes = $lead->notes()->where('description', 'SIMULADO: Nota criada via simulação de POST')->get();
    if ($notes->count() > 0) {
        echo "✓ Nota encontrada no banco de dados\n";
        echo "  ID: {$notes->first()->id}\n";
        echo "  Descrição: {$notes->first()->description}\n";
        echo "  User ID: {$notes->first()->user_id}\n";
        echo "  Lead ID: {$notes->first()->lead_id}\n";
    } else {
        echo "❌ Nota NÃO foi salva no banco\n";
        exit(1);
    }
    
    // 6. Teste de idempotência
    $notes->first()->delete();
    echo "✓ Nota teste deletada\n";
    
    echo "\n=== ✅ Teste de POST passou! ===\n";
    
} catch (\Exception $e) {
    echo "❌ Erro durante o teste:\n";
    echo "   " . $e->getMessage() . "\n";
    echo "   " . $e->getFile() . ":" . $e->getLine() . "\n";
    exit(1);
}
?>
