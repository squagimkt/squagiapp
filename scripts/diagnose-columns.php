#!/usr/bin/env php
<?php

/**
 * DIAGNÓSTICO DETALHADO DE COLUNAS PROBLEMÁTICAS
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "\n╔════════════════════════════════════════════════════════════╗\n";
echo "║                DIAGNÓSTICO DETALHADO                        ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";

// 1. Verificar coluna 'role' em users
echo "🔍 COLUNA 'role' em users:\n";
echo "───────────────────────────────────────────────────────────\n";

$roles = DB::select("SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'users' AND COLUMN_NAME = 'role' AND TABLE_SCHEMA = 'squagi'");

if ($roles) {
    $role = $roles[0];
    echo "   Tipo: {$role->COLUMN_TYPE}\n";
    echo "   Nullable: {$role->IS_NULLABLE}\n";
    echo "   Default: {$role->COLUMN_DEFAULT}\n\n";
    
    // Extrair tamanho
    if (preg_match('/varchar\((\d+)\)/i', $role->COLUMN_TYPE, $match)) {
        $size = $match[1];
        echo "   Tamanho: {$size} caracteres\n";
        echo "   'collaborator' tem: 11 caracteres\n";
        if ($size < 11) {
            echo "   ❌ PROBLEMA: Coluna é menor que 'collaborator'\n";
        }
    }
} else {
    echo "   ❌ Coluna não encontrada\n";
}

// 2. Verificar ENUM status em colab_payments
echo "\n\n🔍 COLUNA 'status' em colab_payments:\n";
echo "───────────────────────────────────────────────────────────\n";

$statuses = DB::select("SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'colab_payments' AND COLUMN_NAME = 'status' AND TABLE_SCHEMA = 'squagi'");

if ($statuses) {
    $status = $statuses[0];
    echo "   Tipo: {$status->COLUMN_TYPE}\n";
    echo "   Nullable: {$status->IS_NULLABLE}\n";
    echo "   Default: {$status->COLUMN_DEFAULT}\n\n";
    
    // Extrair valores ENUM
    if (preg_match_all("/'([^']+)'/", $status->COLUMN_TYPE, $matches)) {
        echo "   Valores permitidos ENUM: " . implode(', ', $matches[1]) . "\n";
        if (in_array('paid', $matches[1])) {
            echo "   ✅ 'paid' está no ENUM\n";
        } else {
            echo "   ❌ 'paid' NÃO está no ENUM\n";
        }
    }
} else {
    echo "   ❌ Coluna não encontrada\n";
}

// 3. Verificar o que existe em leads
echo "\n\n🔍 COLUNAS em leads:\n";
echo "───────────────────────────────────────────────────────────\n";

$leadColumns = DB::select("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'leads' AND TABLE_SCHEMA = 'squagi' ORDER BY ORDINAL_POSITION");

if ($leadColumns) {
    $columns = array_map(fn($c) => $c->COLUMN_NAME, $leadColumns);
    echo "   Todas as colunas: " . implode(', ', $columns) . "\n\n";
    
    if (in_array('created_by', $columns)) {
        echo "   ✅ Coluna 'created_by' EXISTE\n";
    } else {
        echo "   ❌ Coluna 'created_by' NÃO EXISTE\n";
        echo "   Coluna de relacionamento com usuário: user_id?\n";
        if (in_array('user_id', $columns)) {
            echo "   ✅ Sim, 'user_id' existe (provável creator do lead)\n";
        }
    }
} else {
    echo "   ❌ Tabela não encontrada\n";
}

// 4. Verificar migrations aplicadas
echo "\n\n🔍 ÚLTIMAS MIGRATIONS:\n";
echo "───────────────────────────────────────────────────────────\n";

$migrations = DB::table('migrations')->orderBy('batch', 'desc')->limit(5)->get();

foreach ($migrations as $m) {
    echo "   - {$m->migration}\n";
}

echo "\n";
