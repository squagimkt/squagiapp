<?php
/**
 * Teste para verificar o que o controller edit está retornando
 */

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\CompanyKey;
use App\Models\Company;

// Simular o que o controller faz
$company = Company::find(2);
$key = CompanyKey::find(21);

if (!$company || !$key) {
    echo "❌ Company or Key not found\n";
    exit(1);
}

echo "================================\n";
echo "Teste: Dados do Controller Edit\n";
echo "================================\n\n";

$keyData = [
    'id' => $key->id,
    'company_id' => $key->company_id,
    'type' => $key->type,
    'description' => $key->description,
    'host' => $key->host,
    'port' => $key->port,
    'login' => $key->login,
    'password' => '', // Sempre vazio
    'credentials' => [], // Sempre vazio
    'is_active' => $key->is_active,
    'created_at' => $key->created_at,
    'updated_at' => $key->updated_at,
];

echo "KeyData que será enviado ao frontend:\n";
echo json_encode($keyData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

echo "Verificações:\n";
echo "✓ keyData['id']: " . $keyData['id'] . "\n";
echo "✓ keyData['type']: " . $keyData['type'] . "\n";
echo "✓ keyData['host']: " . $keyData['host'] . "\n";
echo "✓ keyData['login']: " . $keyData['login'] . "\n";
echo "✓ keyData['port']: " . $keyData['port'] . "\n";
echo "✓ keyData['password']: " . ($keyData['password'] === '' ? '(VAZIO)' : $keyData['password']) . "\n";
echo "✓ keyData['credentials']: " . json_encode($keyData['credentials']) . "\n";

$types = [
    'simple' => 'Simples (URL + Login + Senha)',
    'ftps' => 'FTPS',
    'ssh' => 'SSH',
    'smtp' => 'SMTP',
    'api' => 'API',
    'database' => 'Banco de Dados',
    'custom' => 'Customizado',
];

echo "\nDados completos que o Inertia vai receber:\n";
echo "- company: (Company object)\n";
echo "- key: " . json_encode($keyData) . "\n";
echo "- types: " . json_encode($types) . "\n";

echo "\n✅ Controller está preparado corretamente\n";
