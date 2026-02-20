<?php

use Illuminate\Support\Facades\DB;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = DB::table('users')->where('id', 1)->first();

echo "User ID: 1\n";
echo "Role: " . ($user->role ?? 'NULL') . "\n";
echo "\n";

if ($user->role !== 'admin') {
    echo "❌ User 1 não é admin!\n";
    echo "Atualizando role para 'admin'...\n";
    
    DB::table('users')->where('id', 1)->update(['role' => 'admin']);
    
    $updated = DB::table('users')->where('id', 1)->first();
    echo "✓ Role atualizada para: " . $updated->role . "\n";
} else {
    echo "✓ User 1 já é admin\n";
}
