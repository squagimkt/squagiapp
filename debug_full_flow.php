<?php

use App\Models\User;
use App\Models\Company;
use Illuminate\Support\Facades\Gate;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Simular autenticação como User 1
$user = User::find(1);
auth()->setUser($user);

echo "═══════════════════════════════════════════════════════\n";
echo "DEBUG: Simulando requisição GET /admin/companies/2/keys\n";
echo "═══════════════════════════════════════════════════════\n\n";

echo "User: {$user->name} (ID: {$user->id})\n";
echo "User Role (aplicação): {$user->role}\n\n";

$company = Company::find(2);
if (!$company) {
    dd("❌ Empresa 2 não encontrada!");
}

echo "Company: {$company->name} (ID: {$company->id})\n\n";

// Debug: Verificar relacionamento
echo "─── Verificar relacionamento company_users ───\n";
$relation = \DB::table('company_users')
    ->where('user_id', $user->id)
    ->where('company_id', $company->id)
    ->first();

if ($relation) {
    echo "✓ Usuário vinculado\n";
    echo "  - Role em company_users: {$relation->role}\n";
    echo "  - Status: " . ($relation->status ? 'Ativo' : 'Inativo') . "\n";
} else {
    echo "✗ Usuário NÃO vinculado\n";
}

echo "\n─── Calling Controller's authorize() ───\n";

// Simular o que o controller faz
try {
    // Simulando $this->authorize('viewAny', $company) do controller
    Gate::authorize('viewAny', $company);
    echo "✓ Gate::authorize('viewAny', \$company) PASSOU!\n";
} catch (\Illuminate\Auth\Access\AuthorizationException $e) {
    echo "✗ Gate::authorize('viewAny', \$company) FALHOU!\n";
    echo "  Mensagem: " . $e->getMessage() . "\n";
    
    // Debug adicional
    echo "\n─── Debug adional ───\n";
    
    // Tentar traçar o erro
    $policy = new \App\Policies\CompanyKeyPolicy();
    $result = $policy->viewAny($user, $company);
    echo "Policy->viewAny(\$user, \$company): " . ($result ? 'true' : 'false') . "\n";
    
    // Verificar query
    echo "\nQuery direto:\n";
    $query = $user->companies()
        ->where('company_id', $company->id)
        ->wherePivot('status', true);
    
    echo "SQL: " . $query->toSql() . "\n";
    echo "Bindings: " . implode(", ", $query->getBindings()) . "\n";
    echo "Resultado: " . ($query->exists() ? 'EXISTE' : 'NÃO EXISTE') . "\n";
}

echo "\n═══════════════════════════════════════════════════════\n";
