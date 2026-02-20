<?php

// Simula uma requisição HTTP para a rota de edit
require 'bootstrap/app.php';

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

// Criar um request GET para a rota edit
$request = Request::create('/admin/companies/2/keys/22/edit', 'GET');

// Executar o request através do kernel
try {
    // Autenticar como user 1
    $user = \App\Models\User::find(1);
    if ($user) {
        auth()->setUser($user);
        echo "✅ Autenticado como User ID: {$user->id}\n";
    } else {
        echo "❌ User ID 1 não encontrado\n";
        exit;
    }

    // Obtém a Company e Key
    $company = \App\Models\Company::find(2);
    $key = \App\Models\CompanyKey::find(22);

    if (!$company) {
        echo "❌ Company ID 2 não existe\n";
        exit;
    }

    if (!$key) {
        echo "❌ Key ID 22 não existe\n";
        exit;
    }

    echo "✅ Company 2: " . $company->uuid . "\n";
    echo "✅ Key 22: Type=" . $key->type . ", Host=" . $key->host . "\n";

    // Verificar autorização
    $userCanUpdate = auth()->user()->can('update', $key);
    echo "✅ Autorização para UPDATE: " . ($userCanUpdate ? 'SIM' : 'NÃO') . "\n";

    // Replicar exatamente o que o controller faz
    $controller = app('App\Http\Controllers\CompanyKeyController');
    
    // Verificar se há método reflection para chamar
    $reflectionMethod = new ReflectionMethod($controller, 'edit');
    
    echo "\n📋 DADOS QUE SERÃO ENVIADOS:\n";
    echo "=================================\n";
    
    // Preparar dados da chave com campos descriptografados
    $keyData = [
        'id' => $key->id,
        'company_id' => $key->company_id,
        'type' => $key->type,
        'description' => $key->description,
        'host' => $key->host,
        'port' => $key->port,
        'login' => $key->login,
        'password' => '',
        'credentials' => [],
        'is_active' => $key->is_active,
        'created_at' => $key->created_at,
        'updated_at' => $key->updated_at,
    ];

    echo json_encode($keyData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    
    echo "\n✅ TUDO PRONTO PARA ENVIAR\n";
    echo "Se o Vue não está recebendo isso, o problema está no:\n";
    echo "- Middleware de autenticação\n";
    echo "- Middleware de autorização\n";
    echo "- Inertia render/response\n";
    echo "- Browser network request\n";

} catch (\Exception $e) {
    echo "❌ ERRO: " . $e->getMessage() . "\n";
    echo "Stack: " . $e->getTraceAsString() . "\n";
}
