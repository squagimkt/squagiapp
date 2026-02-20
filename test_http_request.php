<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Simular uma requisição POST do formulário
try {
    // Dados que viriam do formulário Vue
    $companyId = 2;
    $userId = 1;
    
    $data = [
        'type' => 'simple',
        'description' => 'Teste credencial via formulário',
        // Faltando host, login, password
    ];
    
    echo "[1] Iniciando validação...\n";
    
    // Usar o Validator diretamente
    $formRequest = new \App\Http\Requests\StoreCompanyKeyRequest();
    $rules = $formRequest->rules();
    
    echo "[2] Validando dados...\n";
    echo "Regras: " . json_encode($rules, JSON_PRETTY_PRINT) . "\n";
    
    // O problema é que em um Validator direto, não temos $this->input()
    // Precisamos buscar do array de dados
    $type = $data['type'] ?? null;
    $typeRules = \App\Models\CompanyKey::getValidationRulesByType($type);
    
    echo "Tipo: " . $type . "\n";
    echo "Regras type-specific: " . json_encode($typeRules, JSON_PRETTY_PRINT) . "\n";
    
    $allRules = array_merge($rules, $typeRules);
    echo "Regras completas: " . json_encode($allRules, JSON_PRETTY_PRINT) . "\n";
    
    $validator = \Illuminate\Support\Facades\Validator::make($data, $allRules);
    
    if ($validator->fails()) {
        echo "✗ Validação falhou:\n";
        foreach ($validator->errors()->all() as $error) {
            echo "  - $error\n";
        }
        throw new Exception("Validação falhou");
    }
    
    $validated = $validator->validated();
    echo "✓ Validação passou\n";
    echo "Dados validados: " . json_encode($validated, JSON_UNESCAPED_SLASHES) . "\n";
    
    echo "\n[3] Preparando para criar registro...\n";
    
    // Completar dados
    $validated['company_id'] = $companyId;
    $validated['created_by'] = $userId;
    $validated['updated_by'] = $userId;
    
    // Gerar nome automaticamente
    $typeLabels = [
        'simple' => 'Simples',
        'ftps' => 'FTPS',
        'ssh' => 'SSH',
        'smtp' => 'SMTP',
        'api' => 'API',
        'database' => 'Banco de Dados',
    ];
    $typeLabel = $typeLabels[$validated['type']] ?? 'Desconhecido';
    $validated['name'] = $typeLabel . ' - ' . \Illuminate\Support\Facades\Date::now()->format('d/m/Y H:i');
    
    echo "Nome gerado: " . $validated['name'] . "\n";
    
    echo "\n[4] Criando CompanyKey...\n";
    
    $key = \App\Models\CompanyKey::create($validated);
    
    echo "\n✓ SUCESSO! Credencial criada com ID: " . $key->id . "\n";
    echo "- Nome: " . $key->name . "\n";
    echo "- Tipo: " . $key->type . "\n";
    echo "- Descrição: " . $key->description . "\n";
    echo "- Company: " . $key->company_id . "\n";
    
} catch (\Illuminate\Validation\ValidationException $e) {
    echo "\n✗ ERRO DE VALIDAÇÃO:\n";
    foreach ($e->errors() as $field => $errors) {
        echo "  - $field: " . implode(', ', $errors) . "\n";
    }
} catch (\Exception $e) {
    echo "\n✗ ERRO: " . $e->getMessage() . "\n";
    echo "Arquivo: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "\nStack trace:\n";
    echo $e->getTraceAsString() . "\n";
}
