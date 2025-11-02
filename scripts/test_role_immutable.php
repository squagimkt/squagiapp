<?php

// Script para testar imutabilidade de users.role
// Executar: php scripts/test_role_immutable.php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\DB;

echo "== Teste de role imutável ==\n";

$count = User::count();
echo "Users no DB: {$count}\n";

$u = User::first();
if (!$u) {
    echo "Nenhum usuário encontrado — verifique se os seeders criaram usuários.\n";
    exit(0);
}

echo "Usuário #{$u->id} role atual: {$u->role}\n";

// Tentar alterar via Eloquent
try {
    echo "Tentando alterar role via Eloquent (save)...\n";
    $old = $u->role;
    $u->role = ($old === 'admin' ? 'user' : 'admin');
    $u->save();
    $refreshed = User::find($u->id);
    echo "Depois do save, role: {$refreshed->role}\n";
} catch (Throwable $e) {
    echo "Erro ao salvar via Eloquent: " . $e->getMessage() . "\n";
}

// Tentar alterar via raw SQL (deve falhar se trigger existir)
try {
    echo "Tentando alterar role via DB::statement (raw SQL)...\n";
    $rawTarget = ($u->role === 'admin' ? 'user' : 'admin');
    DB::statement('UPDATE `users` SET `role` = ? WHERE `id` = ?', [$rawTarget, $u->id]);
    $refreshed2 = User::find($u->id);
    echo "Depois do raw update, role: {$refreshed2->role}\n";
} catch (Throwable $e) {
    echo "Erro do raw update (esperado se trigger bloqueou): " . $e->getMessage() . "\n";
}

echo "== Fim do teste ==\n";
