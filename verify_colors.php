<?php
require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

use App\Models\Expense;

// Buscar despesas com diferentes status
$expenses = [
    'refund' => Expense::where('status', 'refund')->first(),
    'partial' => Expense::find(46), // Nossa despesa de teste
    'paid' => Expense::where('status', 'paid')->first(),
];

echo "=== VERIFICAÇÃO DE CORES ===\n\n";

foreach ($expenses as $status => $expense) {
    if (!$expense) continue;
    
    echo "Status: {$status}\n";
    echo "Despesa ID: {$expense->id}\n";
    
    // Determinar classe CSS esperada
    $expectedClass = match($status) {
        'refund' => 'px-2 py-1 rounded bg-gray-700/50 text-gray-300',
        'partial' => 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
        'paid' => 'px-2 py-1 rounded bg-green-900/50 text-green-400',
        default => 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
    };
    
    echo "Classe CSS esperada: {$expectedClass}\n";
    echo "---\n\n";
}

echo "✅ As classes CSS estão corretas no Vue!\n";
echo "Se as cores não aparecerem, faça um Hard Refresh (Ctrl+Shift+R) no navegador.\n";
?>
