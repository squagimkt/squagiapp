#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "\n🔍 VERIFICAR SCHEMA DE TABELAS\n";
echo "═════════════════════════════════════════════════════════\n\n";

// Services
echo "📦 Tabela 'services':\n";
$serviceColumns = DB::select("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'services' AND TABLE_SCHEMA = 'squagi' ORDER BY ORDINAL_POSITION");
$cols = array_map(fn($c) => $c->COLUMN_NAME, $serviceColumns);
echo "   Colunas: " . implode(', ', $cols) . "\n";
if (in_array('lead_id', $cols)) {
    echo "   ✅ Tem 'lead_id'\n";
} else {
    echo "   ❌ NÃO TEM 'lead_id'\n";
}

// Estimates
echo "\n📦 Tabela 'estimates':\n";
$estimateColumns = DB::select("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'estimates' AND TABLE_SCHEMA = 'squagi' ORDER BY ORDINAL_POSITION");
$cols = array_map(fn($c) => $c->COLUMN_NAME, $estimateColumns);
echo "   Colunas: " . implode(', ', $cols) . "\n";
if (in_array('created_by', $cols)) {
    echo "   ✅ Tem 'created_by'\n";
} else {
    echo "   ❌ NÃO TEM 'created_by'\n";
}

echo "\n";
