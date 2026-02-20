<?php

use App\Models\User;
use App\Models\Company;
use App\Policies\CompanyKeyPolicy;
use Illuminate\Support\Facades\DB;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Simular autenticação
$user = User::find(1);
auth()->setUser($user);

echo "User: {$user->name} (ID: {$user->id})\n";
echo "User Role: {$user->role}\n";
echo str_repeat("=", 60) . "\n";

$company = Company::find(2);
echo "Company: {$company->name} (ID: {$company->id})\n";
echo str_repeat("=", 60) . "\n";

// Check company_users relation
$relation = DB::table('company_users')
    ->where('user_id', $user->id)
    ->where('company_id', $company->id)
    ->first();

if ($relation) {
    echo "✓ User vinculado à empresa\n";
    echo "  Role em company_users: {$relation->role}\n";
    echo "  Status: " . ($relation->status ? 'Ativo' : 'Inativo') . "\n";
} else {
    echo "✗ User NÃO vinculado à empresa\n";
}

echo str_repeat("=", 60) . "\n";

// Test the policy directly
$policy = new CompanyKeyPolicy();

echo "Testando Policy Methods:\n";
echo "- viewAny: " . ($policy->viewAny($user, $company) ? '✓ SIM' : '✗ NÃO') . "\n";

// Also try via Gate
echo "\nTestando via Gate:\n";
try {
    if (\Illuminate\Support\Facades\Gate::authorize('viewAny', $company)) {
        echo "✓ Gate::authorize PASSOU\n";
    }
} catch (\Illuminate\Auth\Access\AuthorizationException $e) {
    echo "✗ Gate::authorize FALHOU: " . $e->getMessage() . "\n";
}
