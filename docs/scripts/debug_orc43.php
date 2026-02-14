<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Verificando Activity Log para ORC-43 ===\n\n";

$logs = DB::table('activity_logs')
    ->where('category', 'estimate')
    ->where('model_id', 43)
    ->select('id', 'action', 'description', 'created_at')
    ->orderBy('created_at', 'desc')
    ->get();

foreach ($logs as $log) {
    echo "ID: {$log->id}\n";
    echo "Ação: {$log->action}\n";
    echo "Descrição completa:\n";
    echo "---\n{$log->description}\n---\n";
    echo "Data: {$log->created_at}\n";
    echo "\n";
}

// Verificar também o Estimate
$estimate = DB::table('estimates')
    ->where('id', 43)
    ->select('id', 'status', 'duedate', 'total')
    ->first();

if ($estimate) {
    echo "=== Dados do Orçamento ORC-43 ===\n";
    echo "Status: {$estimate->status}\n";
    echo "Vencimento: {$estimate->duedate}\n";
    echo "Total: {$estimate->total}\n";
}
