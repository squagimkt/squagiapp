#!/usr/bin/env php
<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;

echo "🔍 VERIFICANDO PERMISSÕES DO USUÁRIO:\n";
echo "====================================\n\n";

$user = User::find(1);

echo "User: {$user->email}\n";
echo "ID: {$user->id}\n";
echo "Name: {$user->name}\n\n";

// Verificar role
echo "Verificando Role/Permissões:\n";
if (method_exists($user, 'is_admin')) {
    echo "- is_admin: " . ($user->is_admin ? 'SIM' : 'NÃO') . "\n";
}

if (method_exists($user, 'roles')) {
    $roles = $user->roles()->pluck('name')->toArray();
    echo "- Roles: " . (count($roles) > 0 ? implode(', ', $roles) : 'NENHUMA') . "\n";
}

if (method_exists($user, 'hasRole')) {
    $isAdmin = $user->hasRole('admin');
    echo "- hasRole('admin'): " . ($isAdmin ? 'SIM' : 'NÃO') . "\n";
}

// Verificar todas as colunas relevantes
$columns = $user->getAttributes();
echo "\n📊 Todas as colunas do usuário:\n";
foreach ($columns as $key => $value) {
    if (str_contains($key, 'admin') || str_contains($key, 'role') || str_contains($key, 'permission')) {
        echo "   - {$key}: {$value}\n";
    }
}

echo "\n📋 Schema do usuário:\n";
foreach ($columns as $key => $value) {
    echo "   - {$key}: " . gettype($value) . "\n";
}
