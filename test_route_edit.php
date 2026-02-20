<?php
/**
 * Teste: Simular o que acontece quando acessamos a rota de edição
 */

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\CompanyKey;
use App\Models\Company;
use Illuminate\Support\Facades\Auth;

echo "================================\n";
echo "Teste: Route Edit /admin/companies/2/keys/22/edit\n";
echo "================================\n\n";

// Verificar se credencial existe
$company = Company::find(2);
$key = CompanyKey::find(22);

echo "1. Verificando dados básicos:\n";
echo "   Company ID 2 existe? " . ($company ? 'SIM' : 'NÃO') . "\n";
echo "   Key ID 22 existe? " . ($key ? 'SIM' : 'NÃO') . "\n";

if (!$company || !$key) {
    echo "\n❌ PROBLEMA ENCONTRADO!\n";
    if (!$company) {
        echo "   - Empresa ID 2 não existe no banco\n";
    }
    if (!$key) {
        echo "   - Credencial ID 22 não existe no banco\n";
    }
    echo "\nTente com IDs que existem:\n";
    
    $existingCompanies = Company::limit(5)->get(['id', 'name']);
    echo "   Empresas disponíveis:\n";
    foreach ($existingCompanies as $c) {
        echo "     - ID {$c->id}: {$c->name}\n";
    }
    
    $existingKeys = CompanyKey::limit(5)->get(['id', 'company_id', 'type']);
    echo "   Credenciais disponíveis:\n";
    foreach ($existingKeys as $k) {
        echo "     - ID {$k->id} (Company {$k->company_id}, Type {$k->type})\n";
    }
    exit(0);
}

echo "\n2. Verificando autorização:\n";
echo "   Key company_id: " . $key->company_id . "\n";
echo "   Company ID passado: 2\n";
echo "   Match? " . (($key->company_id == 2) ? 'SIM' : 'NÃO') . "\n";

if ($key->company_id != 2) {
    echo "\n❌ PROBLEMA: Key não pertence a essa company!\n";
    exit(1);
}

echo "\n3. Verificando dados da credencial:\n";
echo "   ID: " . $key->id . "\n";
echo "   Type: " . $key->type . "\n";
echo "   Company ID: " . $key->company_id . "\n";
echo "   Host: " . $key->host . "\n";
echo "   Login: " . $key->login . "\n";
echo "   Description: " . ($key->description ?? '(null)') . "\n";

echo "\n4. Simulando o que o controller enviaria:\n";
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
];

echo json_encode($keyData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";

echo "\n✅ TUDO OK - Os dados deveriam estar sendo enviados\n";
echo "\nSe ainda assim não aparece, o problema está em:\n";
echo "- Middleware de autenticação\n";
echo "- Middleware de autorização\n";
echo "- Erro durante o render do Inertia\n";
echo "\nVerifique o arquivo 'storage/logs/laravel.log'\n";
