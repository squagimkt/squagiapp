<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "=== Verificação da Tabela Notes ===\n\n";

if (!Schema::hasTable('notes')) {
    echo "❌ ERRO: Tabela 'notes' NÃO EXISTE!\n";
    exit(1);
}

echo "✓ Tabela 'notes' existe\n\n";

$columns = Schema::getColumns('notes');
echo "Colunas da tabela:\n";
foreach($columns as $col) {
    echo "  - {$col['name']} ({$col['type']})\n";
}

echo "\n=== Teste de Criação de Nota ===\n";
$lead = DB::table('leads')->first();
if (!$lead) {
    echo "❌ Nenhum lead encontrado. Execute: php artisan db:seed\n";
    exit(1);
}

echo "✓ Lead encontrado: ID {$lead->id}\n";

$result = DB::table('notes')->insert([
    'lead_id' => $lead->id,
    'user_id' => 1,
    'company_id' => $lead->company_id,
    'description' => 'Teste de nota',
    'created_at' => now(),
    'updated_at' => now(),
]);

if ($result) {
    echo "✓ Nota testada com sucesso!\n";
    $count = DB::table('notes')->where('lead_id', $lead->id)->count();
    echo "  Total de notas para este lead: {$count}\n";
    
    // Cleanup
    DB::table('notes')->where('description', 'Teste de nota')->delete();
    echo "✓ Nota testada deletada\n";
} else {
    echo "❌ Erro ao inserir nota no banco\n";
    exit(1);
}
?>
