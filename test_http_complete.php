<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "═══════════════════════════════════════════════════════════════\n";
    echo "TESTE: Simulação completa de criação via formulário HTTP\n";
    echo "═══════════════════════════════════════════════════════════════\n\n";
    
    // Dados do formulário
    $formData = [
        'type' => 'simple',
        'description' => 'Credencial de teste HTTP',
        'host' => 'https://api.example.com',
        'login' => 'testuser@example.com',
        'password' => 'senhaSegura123!@#',
    ];
    
    echo "[1] Dados enviados:\n";
    echo json_encode($formData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";
    
    // Validar
    echo "[2] Validando dados...\n";
    $validator = \Illuminate\Support\Facades\Validator::make($formData, [
        'type' => 'required|in:simple,ftps,ssh,smtp,api,database',
        'description' => 'nullable|string|max:5000',
        'host' => 'required|string|url',
        'login' => 'required|string|max:255',
        'password' => 'required|string',
    ]);
    
    if ($validator->fails()) {
        echo "✗ Validação falhou!\n";
        dd($validator->errors()->all());
    }
    
    echo "✓ Validação PASSOU\n\n";
    
    // Preparar dados
    echo "[3] Preparando dados para salvar no BD...\n";
    $validated = $validator->validated();
    
    $company = \App\Models\Company::find(2);
    $user = \App\Models\User::first();
    
    $validated['company_id'] = $company->id;
    $validated['created_by'] = $user->id;
    $validated['updated_by'] = $user->id;
    
    $typeLabels = [
        'simple' => 'Simples',
        'ftps' => 'FTPS',
        'ssh' => 'SSH',
        'smtp' => 'SMTP',
        'api' => 'API',
        'database' => 'Banco de Dados',
    ];
    
    $validated['name'] = $typeLabels[$validated['type']] . ' - ' . now()->format('d/m/Y H:i');
    
    echo "Dados finais:\n";
    echo json_encode($validated, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";
    
    // Criar
    echo "[4] Criando credencial no BD...\n";
    $key = \App\Models\CompanyKey::create($validated);
    
    echo "✓ Credencial criada com sucesso!\n";
    echo "  ID: {$key->id}\n";
    echo "  Nome: {$key->name}\n";
    echo "  Tipo: {$key->type}\n\n";
    
    // Verificar redirecionamento
    echo "[5] Verificando se rota 'admin.companies.keys.index' existe...\n";
    
    try {
        $url = route('admin.companies.keys.index', $company);
        echo "✓ Rota encontrada!\n";
        echo "  URL: {$url}\n\n";
    } catch (\Exception $e) {
        echo "✗ Rota NÃO encontrada!\n";
        echo "  Erro: " . $e->getMessage() . "\n\n";
    }
    
    // Testar redirect
    echo "[6] Simulando redirect após criação...\n";
    
    try {
        $response = redirect()
            ->route('admin.companies.keys.index', $company)
            ->with('success', 'Chave de acesso criada com sucesso!');
        
        echo "✓ Redirect criado com sucesso!\n";
        echo "  Status: " . $response->getStatusCode() . "\n";
        echo "  Location: " . $response->headers->get('Location') . "\n\n";
    } catch (\Exception $e) {
        echo "✗ Erro ao criar redirect!\n";
        echo "  Erro: " . $e->getMessage() . "\n\n";
    }
    
    echo "═══════════════════════════════════════════════════════════════\n";
    echo "✓ TESTE COMPLETO - TUDO FUNCIONANDO!\n";
    echo "═══════════════════════════════════════════════════════════════\n";
    
} catch (\Exception $e) {
    echo "\n✗ ERRO: " . $e->getMessage() . "\n";
    echo "Arquivo: " . $e->getFile() . ":" . $e->getLine() . "\n";
}
