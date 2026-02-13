<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\Lead;
use App\Models\Note;

echo "=== Teste Completo do Sistema de Notas ===\n\n";

// 1. Buscar um lead
$lead = Lead::first();
if (!$lead) {
    echo "❌ Nenhum lead encontrado. Execute: php artisan db:seed\n";
    exit(1);
}
echo "✓ Lead encontrado: ID {$lead->id} - {$lead->first_name} {$lead->last_name}\n";

// 2. Limpar notas antigas de teste
Note::where('lead_id', $lead->id)->where('description', 'like', 'TESTE%')->delete();
echo "✓ Notas antigas de teste limpas\n";

// 3. Criar uma nova nota via Model
$note = $lead->notes()->create([
    'description' => 'TESTE: Esta é uma nota de teste criada via PHP',
    'user_id' => 1,
    'company_id' => $lead->company_id,
    'task_id' => null,
]);

if ($note && $note->id) {
    echo "✓ Nota criada com sucesso! ID: {$note->id}\n";
} else {
    echo "❌ Erro ao criar nota\n";
    exit(1);
}

// 4. Verificar se está sendo retornada
$notes = $lead->notes()->with('task')->orderBy('created_at', 'desc')->get();
echo "✓ Total de notas do lead: {$notes->count()}\n";

$testNote = $notes->first();
if ($testNote && $testNote->description === 'TESTE: Esta é uma nota de teste criada via PHP') {
    echo "✓ Nota recuperada corretamente com descrição intacta\n";
} else {
    echo "❌ Erro ao recuperar nota criada\n";
    exit(1);
}

// 5. Teste de atualização
$testNote->description = 'TESTE: Nota atualizada';
$testNote->save();

$updated = Note::find($testNote->id);
if ($updated->description === 'TESTE: Nota atualizada') {
    echo "✓ Nota atualizada com sucesso\n";
} else {
    echo "❌ Erro ao atualizar nota\n";
    exit(1);
}

// 6. Limpeza
$note->delete();
echo "✓ Nota testada deletada\n";

echo "\n=== ✅ Todos os testes passaram! ===\n";
?>
