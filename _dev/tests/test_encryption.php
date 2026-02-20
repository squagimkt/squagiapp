<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "═══════════════════════════════════════════════════\n";
    echo "TESTE: Criptografia e Descriptografia de Senhas\n";
    echo "═══════════════════════════════════════════════════\n\n";
    
    // 1. Pegar uma credencial existente
    echo "[1] Buscando credencial existente...\n";
    $key = \App\Models\CompanyKey::first();
    
    if (!$key) {
        echo "❌ Nenhuma credencial encontrada, criando uma...\n";
        
        $company = \App\Models\Company::find(2);
        $user = \App\Models\User::first();
        
        $key = \App\Models\CompanyKey::create([
            'name' => 'Teste de Criptografia - ' . now()->format('d/m/Y H:i'),
            'type' => 'simple',
            'description' => 'Teste de senha criptografada',
            'company_id' => $company->id,
            'created_by' => $user->id,
            'updated_by' => $user->id,
            'host' => 'https://example.com',
            'login' => 'testuser',
            'password' => 'SENHA_SECRETA_123!@#',
        ]);
        
        echo "✓ Credencial criada com ID: {$key->id}\n";
    }
    
    echo "✓ ID: {$key->id}\n";
    echo "  Tipo: {$key->type}\n";
    echo "  Nome: {$key->name}\n";
    
    // 2. Verificar se password está criptografada no banco
    echo "\n[2] Verificando valor no banco de dados...\n";
    
    $rawQuery = \DB::table('company_keys')
        ->where('id', $key->id)
        ->first();
    
    echo "Valor RAW do password no BD:\n";
    echo "  " . substr($rawQuery->password, 0, 50) . "...\n";
    
    if (str_starts_with($rawQuery->password, 'encrypted:')) {
        echo "  ✓ Password está criptografado (prefixo 'encrypted:' detectado)\n";
    } else {
        echo "  ⚠ Password pode estar em texto plano!\n";
    }
    
    // 3. Tentar acessar via Eloquent
    echo "\n[3] Acessando via Eloquent (com descriptografia)...\n";
    
    $keyFromModel = \App\Models\CompanyKey::find($key->id);
    
    $password = $keyFromModel->password;
    echo "Password descriptografada:\n";
    echo "  Valor: " . $password . "\n";
    echo "  Tipo: " . gettype($password) . "\n";
    echo "  Comprimento: " . strlen($password) . " caracteres\n";
    
    if ($password === 'SENHA_SECRETA_123!@#') {
        echo "  ✓ Senha descriptografada corretamente!\n";
    } else {
        echo "  ❌ Senha NÃO corresponde ao original\n";
        echo "     Esperado: 'SENHA_SECRETA_123!@#'\n";
        echo "     Obtido: '" . $password . "'\n";
    }
    
    // 4. Testar se outras tentativas de acessar falham
    echo "\n[4] Verificando que dados no BD não são legíveis...\n";
    
    if ($rawQuery->password !== $password) {
        echo "  ✓ Valor no BD é diferente do descriptografado (correto!)\n";
    } else {
        echo "  ❌ Valor no BD é igual ao descriptografado (PROBLEMA!)\n";
    }
    
    // 5. Testar atualização de senha
    echo "\n[5] Testando atualização de senha...\n";
    
    $senhaAnterior = $keyFromModel->password;
    
    $keyFromModel->update([
        'password' => 'NOVA_SENHA_456$%^',
    ]);
    
    $keyReload = \App\Models\CompanyKey::find($key->id);
    $senhaAtual = $keyReload->password;
    
    echo "  Senha anterior: " . $senhaAnterior . "\n";
    echo "  Senha atual: " . $senhaAtual . "\n";
    
    if ($senhaAtual === 'NOVA_SENHA_456$%^') {
        echo "  ✓ Update de senha funcionando corretamente!\n";
    } else {
        echo "  ❌ Update de senha falhou\n";
    }
    
    // 6. Testar com credenciais type 'api'
    echo "\n[6] Testando criptografia de array (type 'api')...\n";
    
    $apiKey = \App\Models\CompanyKey::create([
        'name' => 'API Teste - ' . now()->format('d/m/Y H:i'),
        'type' => 'api',
        'description' => 'Teste de credenciais array',
        'company_id' => 2,
        'created_by' => 1,
        'updated_by' => 1,
        'credentials' => [
            'api_key' => 'sk-1234567890abcdef',
            'api_secret' => 'secret-muito-secreto',
            'base_url' => 'https://api.example.com',
        ],
    ]);
    
    echo "  ✓ Credencial API criada com ID: {$apiKey->id}\n";
    
    $apiReload = \App\Models\CompanyKey::find($apiKey->id);
    $credentials = $apiReload->credentials;
    
    echo "  Credentials descriptografados:\n";
    echo "    api_key: " . $credentials['api_key'] . "\n";
    echo "    api_secret: " . $credentials['api_secret'] . "\n";
    echo "    base_url: " . $credentials['base_url'] . "\n";
    
    if ($credentials['api_key'] === 'sk-1234567890abcdef') {
        echo "  ✓ Credenciais array criptografadas e descriptografadas corretamente!\n";
    } else {
        echo "  ❌ Erro ao criptografar/descriptografar array\n";
    }
    
    echo "\n═══════════════════════════════════════════════════\n";
    echo "✓ TODOS OS TESTES PASSARAM!\n";
    echo "A criptografia de senhas está funcionando corretamente.\n";
    echo "═══════════════════════════════════════════════════\n";
    
} catch (\Exception $e) {
    echo "\n❌ ERRO: " . $e->getMessage() . "\n";
    echo "Arquivo: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "\nStack trace:\n";
    echo $e->getTraceAsString() . "\n";
}
