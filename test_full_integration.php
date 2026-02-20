<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "[TEST] Teste integrado de criação de credencial\n\n";
    
    // Verificar logs antes
    echo "[1] Limpando logs antigos...\n";
    \Log::channel('stack')->info('=== INICIANDO TESTE ===');
    
    // Pegar um user
    $user = \App\Models\User::first();
    if (!$user) {
        throw new Exception("Nenhum user encontrado no banco");
    }
    
    echo "[2] User: #{$user->id} ({$user->email})\n";
    
    // Verificar se pode acessar a empresa
    $company = \App\Models\Company::find(2);
    if (!$company) {
        throw new Exception("Empresa 2 não encontrada");
    }
    
    echo "[3] Company: #{$company->id}\n";
    echo "     Usuário tem acesso? " . ($user->companies->contains($company) ? "SIM" : "NÃO") . "\n";
    
    // Preparar dados
    $data = [
        'type' => 'simple',
        'description' => 'Credencial teste',
        'host' => 'https://example.com',
        'login' => 'user@example.com', 
        'password' => 'password123',
    ];
    
    echo "\n[4] Dados:\n";
    echo json_encode($data, JSON_PRETTY_PRINT) . "\n";
    
    // Tentar validar manualmente
    echo "\n[5] Testando validação...\n";
    
    $validator = \Illuminate\Support\Facades\Validator::make($data, [
        'type' => 'required|in:simple,ftps,ssh,smtp,api,database',
        'description' => 'nullable|string|max:5000',
        'host' => 'required|string|url',
        'login' => 'required|string|max:255',
        'password' => 'required|string',
    ]);
    
    if ($validator->fails()) {
        echo "❌ Validação falhou:\n";
        dd($validator->errors());
    }
    
    echo "✓ Validação passou\n";
    
    echo "\n[6] Checando autorização...\n";
    
    $policy = new \App\Policies\CompanyPolicy();
    $can = $policy->create($user, $company);
    
    echo "✓ Pode criar: " . ($can ? "SIM" : "NÃO (ERRO!)") . "\n";
    
    echo "\n[7] Criando credencial...\n";
    
    // Preparar dados validados
    $validated = $validator->validated();
    $validated['company_id'] = $company->id;
    $validated['created_by'] = $user->id;
    $validated['updated_by'] = $user->id;
    
    // Gerar nome
    $typeLabels = ['simple' => 'Simples', 'ftps' => 'FTPS', 'ssh' => 'SSH', 'smtp' => 'SMTP', 'api' => 'API', 'database' => 'Banco de Dados'];
    $validated['name'] = ($typeLabels[$validated['type']] ?? $validated['type']) . ' - ' . now()->format('d/m/Y H:i');
    
    echo "Dados para criar:\n";
    echo json_encode($validated, JSON_PRETTY_PRINT) . "\n";
    
    $key = \App\Models\CompanyKey::create($validated);
    
    echo "\n✓ SUCESSO! Credencial criada:\n";
    echo "  - ID: {$key->id}\n";
    echo "  - Nome: {$key->name}\n";
    echo "  - Tipo: {$key->type}\n";
    echo "  - Company: {$key->company_id}\n";
    
    // Buscar nos logs
    echo "\n[8] Verificando logs...\n";
    $logs = \Illuminate\Support\Facades\Storage::disk('logs')->get('laravel.log');
    if (strpos($logs, 'StoreCompanyKeyRequest::rules()') !== false) {
        echo "✓ Log do FormRequest encontrado\n";
        $matches = [];
        if (preg_match('/type_input":"([^"]*)"/', $logs, $matches)) {
            echo "  Type input no log: " . ($matches[1] ?? 'não encontrado') . "\n";
        }
    } else {
        echo "✗ Log do FormRequest NÃO encontrado\n";
    }
    
} catch (\Exception $e) {
    echo "\n❌ ERRO: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
}
