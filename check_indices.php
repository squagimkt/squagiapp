<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

// Get all indices on leads table
$indices = DB::select("SELECT * FROM information_schema.STATISTICS WHERE TABLE_NAME = 'leads' AND TABLE_SCHEMA = DATABASE()");

echo "=== Índices na tabela 'leads' ===\n";
foreach ($indices as $index) {
    echo "Índice: {$index->INDEX_NAME} | Coluna: {$index->COLUMN_NAME} | Seq: {$index->SEQ_IN_INDEX}\n";
}

echo "\n=== Colunas que EXISTEM na tabela 'leads' ===\n";
$columns = DB::select('DESCRIBE leads');
foreach ($columns as $col) {
    echo "- {$col->Field}\n";
}
