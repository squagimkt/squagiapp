<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "=== Verificação da Coluna 'sent' em Reminders ===\n\n";

if (!Schema::hasTable('reminders')) {
    echo "❌ ERRO: Tabela 'reminders' NÃO EXISTE!\n";
    exit(1);
}

echo "✓ Tabela 'reminders' existe\n\n";

if (Schema::hasColumn('reminders', 'sent')) {
    echo "✓ Coluna 'sent' existe\n";
} else {
    echo "❌ Coluna 'sent' NÃO EXISTE - executando migração...\n";
    
    // Adicionar coluna manualmente
    try {
        DB::statement('ALTER TABLE reminders ADD COLUMN sent TINYINT(1) NOT NULL DEFAULT 0 AFTER reminder_datetime');
        echo "✓ Coluna 'sent' adicionada com sucesso!\n";
    } catch (\Exception $e) {
        echo "❌ Erro ao adicionar coluna: " . $e->getMessage() . "\n";
        exit(1);
    }
}

echo "\n=== Teste de Criação de Lembrete ===\n";
$lead = DB::table('leads')->first();
if (!$lead) {
    echo "❌ Nenhum lead encontrado\n";
    exit(1);
}

echo "✓ Lead encontrado: ID {$lead->id}\n";

$result = DB::table('reminders')->insert([
    'lead_id' => $lead->id,
    'user_id' => 1,
    'description' => 'Teste de lembrete',
    'reminder_datetime' => now()->addHours(1),
    'sent' => false,
    'created_at' => now(),
    'updated_at' => now(),
]);

if ($result) {
    echo "✓ Lembrete testado com sucesso!\n";
    $count = DB::table('reminders')->where('lead_id', $lead->id)->count();
    echo "  Total de lembretes para este lead: {$count}\n";
    
    // Cleanup
    DB::table('reminders')->where('description', 'Teste de lembrete')->delete();
    echo "✓ Lembrete testado deletado\n";
} else {
    echo "❌ Erro ao inserir lembrete no banco\n";
    exit(1);
}

echo "\n✅ Tudo OK!\n";
?>
