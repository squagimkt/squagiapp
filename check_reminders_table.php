<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;

echo "=== Verificação da Tabela Reminders ===\n\n";

if (!Schema::hasTable('reminders')) {
    echo "❌ ERRO: Tabela 'reminders' NÃO EXISTE!\n";
    exit(1);
}

echo "✓ Tabela 'reminders' existe\n\n";

$columns = Schema::getColumns('reminders');
echo "Colunas da tabela:\n";
foreach($columns as $col) {
    echo "  - {$col['name']} ({$col['type']})\n";
}
?>
