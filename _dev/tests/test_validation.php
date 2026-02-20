<?php

use Illuminate\Support\Facades\Validator;
use App\Models\CompanyKey;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Testando validação da StoreCompanyKeyRequest\n";
echo str_repeat("=", 60) . "\n\n";

// Simular dados do formulário
$data = [
    'type' => 'simple',
    'description' => 'Teste',
    'host' => 'https://example.com',
    'login' => 'user@example.com',
    'password' => 'senha123',
];

echo "Dados enviados:\n";
print_r($data);
echo "\n";

$type = $data['type'];
$typeRules = CompanyKey::getValidationRulesByType($type);

$rules = array_merge([
    'type' => 'required|in:simple,ftps,ssh,smtp,api,database',
    'description' => 'nullable|string|max:5000',
], $typeRules);

echo "Regras de validação:\n";
print_r($rules);
echo "\n";

$validator = Validator::make($data, $rules);

if ($validator->fails()) {
    echo "✗ Validação FALHOU:\n";
    print_r($validator->errors()->all());
} else {
    echo "✓ Validação PASSOU\n";
}
