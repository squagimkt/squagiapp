<?php

use App\Models\Company;
use Illuminate\Support\Facades\DB;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Simular criação de credencial
$company = Company::find(2);

if (!$company) {
    dd('Empresa 2 não encontrada');
}

echo "Testando criação de CompanyKey\n";
echo str_repeat("=", 60) . "\n\n";

try {
    $data = [
        'company_id' => $company->id,
        'type' => 'simple',
        'description' => 'Teste de criação',
        'host' => 'https://example.com',
        'login' => 'user@example.com',
        'password' => 'senha123',
        'created_by' => 1,
    ];

    // Gerar nome
    $typeLabel = [
        'simple' => 'Simples',
        'ftps' => 'FTPS',
        'ssh' => 'SSH',
        'smtp' => 'SMTP',
        'api' => 'API',
        'database' => 'Banco de Dados',
    ][$data['type']];
    
    $data['name'] = $typeLabel . ' - ' . now()->format('d/m/Y H:i');

    echo "Dados a inserir:\n";
    print_r($data);

    $key = \App\Models\CompanyKey::create($data);

    echo "\n✓ Credencial criada com sucesso!\n";
    echo "ID: {$key->id}\n";
    echo "Name: {$key->name}\n";
    echo "Type: {$key->type}\n";
} catch (\Exception $e) {
    echo "✗ Erro ao criar credencial:\n";
    echo $e->getMessage() . "\n";
}
