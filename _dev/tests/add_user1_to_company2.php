<?php

use Illuminate\Support\Facades\DB;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Adicionando User 1 como owner da Empresa 2...\n";

try {
    DB::table('company_users')->insert([
        'user_id' => 1,
        'company_id' => 2,
        'role' => 'owner',
        'status' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    
    echo "✓ User 1 adicionado à Empresa 2 com sucesso!\n";
    echo "Role: owner\n";
    echo "Status: Ativo\n";
} catch (\Exception $e) {
    echo "✗ Erro ao adicionar: " . $e->getMessage() . "\n";
}
