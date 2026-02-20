<?php

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);

// Simulando uma requisição
$response = $kernel->handle(
    $request = \Illuminate\Http\Request::create(
        '/admin/companies/2/keys/22/edit',
        'GET'
    )
);

// Entrar como usuário para teste
auth()->loginUsingId(1);

// Testar o controller diretamente
try {
    $company = \App\Models\Company::findOrFail(2);
    $key = \App\Models\CompanyKey::findOrFail(22);
    
    echo "=== DADOS DA CHAVE NO BANCO ===\n";
    echo "ID: " . $key->id . "\n";
    echo "Type: " . $key->type . "\n";
    echo "Host: " . $key->host . "\n";
    echo "Port: " . $key->port . "\n";
    echo "Login: " . $key->login . "\n";
    echo "Password (raw): " . substr($key->getAttributes()['password'] ?? 'NULL', 0, 50) . "...\n";
    echo "Password (decrypted): " . ($key->password ?? 'NULL') . "\n";
    echo "Credentials (raw): " . substr($key->getAttributes()['credentials'] ?? 'NULL', 0, 50) . "...\n";
    echo "Credentials (decrypted): " . json_encode($key->credentials) . "\n";
    echo "Description: " . $key->description . "\n";
    
    echo "\n=== TESTANDO WHAT SERIA ENVIADO PARA O FRONTEND ===\n";
    
    $keyData = [
        'id' => $key->id,
        'company_id' => $key->company_id,
        'type' => $key->type,
        'description' => $key->description,
        'host' => $key->host,
        'port' => $key->port,
        'login' => $key->login,
        'password' => $key->password ?? '',
        'credentials' => $key->credentials ?? [],
        'is_active' => $key->is_active,
        'created_at' => $key->created_at,
        'updated_at' => $key->updated_at,
    ];
    
    echo json_encode($keyData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (\Exception $e) {
    echo "❌ ERRO: " . $e->getMessage() . "\n";
    echo "Stack: " . $e->getTraceAsString();
}
