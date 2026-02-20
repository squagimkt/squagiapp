<?php

use Illuminate\Support\Facades\DB;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Check all relationships for user 1
echo "Verificando relacionamento do User 1 com a Empresa 2:\n";
echo str_repeat("=", 60) . "\n";

$relation = DB::table('company_users')
    ->where('user_id', 1)
    ->where('company_id', 2)
    ->first();

if ($relation) {
    echo "✓ User 1 ESTÁ vinculado à Empresa 2\n";
    echo "Role: {$relation->role}\n";
    echo "Status: " . ($relation->status ? 'Ativo' : 'Inativo') . "\n";
} else {
    echo "✗ User 1 NÃO está vinculado à Empresa 2\n";
    echo "\nTodas as empresas do User 1:\n";
    $allCompanies = DB::table('company_users')
        ->where('user_id', 1)
        ->get();
    
    if ($allCompanies->isEmpty()) {
        echo "User 1 não está vinculado a nenhuma empresa!\n";
    } else {
        foreach ($allCompanies as $comp) {
            echo "  - Empresa {$comp->company_id}: role={$comp->role}, status=" . ($comp->status ? 'ativo' : 'inativo') . "\n";
        }
    }
}
