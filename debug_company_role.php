<?php
require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/bootstrap/app.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$request = Illuminate\Http\Request::capture();
$response = $kernel->handle($request);

// Get authenticated user
$user = auth()->user();

if (!$user) {
    dd('Nenhum usuário autenticado');
}

echo "User ID: {$user->id}\n";
echo "User Name: {$user->name}\n";
echo "\n";

// Check company 2
$company = \App\Models\Company::find(2);
if (!$company) {
    dd('Empresa 2 não encontrada');
}

echo "Company ID: {$company->id}\n";
echo "Company Name: {$company->name}\n";
echo "\n";

// Check relationship
$relation = \DB::table('company_users')
    ->where('user_id', $user->id)
    ->where('company_id', $company->id)
    ->first();

if ($relation) {
    echo "✓ Usuário vinculado à empresa\n";
    echo "Role: {$relation->role}\n";
    echo "Status: " . ($relation->status ? 'Ativo' : 'Inativo') . "\n";
} else {
    echo "✗ Usuário NÃO está vinculado à empresa\n";
}

echo "\nTodas as associações do usuário:\n";
$allRelations = \DB::table('company_users')
    ->where('user_id', $user->id)
    ->get();

foreach ($allRelations as $rel) {
    $comp = \App\Models\Company::find($rel->company_id);
    echo "  - Company {$rel->company_id} ({$comp->name}): role={$rel->role}, status=" . ($rel->status ? 'ativo' : 'inativo') . "\n";
}
