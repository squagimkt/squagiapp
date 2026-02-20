<?php

use App\Models\Company;
use Illuminate\Support\Facades\DB;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$result = DB::table('company_users')
    ->where('company_id', 2)
    ->get();

echo "Usuários na empresa 2:\n";
echo str_repeat("=", 50) . "\n";

foreach ($result as $row) {
    echo "User ID: {$row->user_id}\n";
    echo "Role: {$row->role}\n";
    echo "Status: " . ($row->status ? 'Ativo' : 'Inativo') . "\n";
    echo str_repeat("-", 50) . "\n";
}

if ($result->isEmpty()) {
    echo "Nenhum usuário encontrado para a empresa 2.\n";
}
