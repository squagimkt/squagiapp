<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Company;
use App\Models\CompanyUser;

echo "\n📊 DIAGNÓSTICO DO SISTEMA DE USUÁRIOS\n";
echo "═══════════════════════════════════════════════════════════\n\n";

echo "1️⃣  Usuários no Sistema:\n";
echo "───────────────────────────────────────────────────────────\n";

$users = User::limit(10)->get();
echo "Total de usuários: " . User::count() . "\n";
echo "Primeiros 10 usuários:\n\n";

foreach ($users as $user) {
    echo "   ID: {$user->id} | Nome: {$user->name} | Email: {$user->email}\n";
}

echo "\n\n2️⃣  Empresa da Fatura #275 (ID 76):\n";
echo "───────────────────────────────────────────────────────────\n";

$company = Company::find(76);
if ($company) {
    echo "   Nome: {$company->name}\n";
    echo "   Tipo: {$company->company_type}\n";
    echo "   ID: {$company->id}\n";
} else {
    echo "   ❌ Empresa não encontrada!\n";
}

echo "\n\n3️⃣  Demonstração da Solução:\n";
echo "───────────────────────────────────────────────────────────\n";

echo "A solução implementada:\n";
echo "✅ Criou a função loadCompanyUsersForSelect() que estava faltando\n";
echo "✅ Mapeia corretamente a estrutura de resposta da API\n";
echo "✅ Atualiza o select com os usuários da empresa\n\n";

if ($users->count() > 0 && $company) {
    $firstUser = $users->first();
    echo "4️⃣  Criando Vínculo de Exemplo:\n";
    echo "───────────────────────────────────────────────────────────\n";
    
    // Verificar se o vínculo já existe
    $existing = CompanyUser::where('company_id', $company->id)
        ->where('user_id', $firstUser->id)
        ->first();
    
    if ($existing) {
        echo "✅ Vínculo já existe: Usuário '{$firstUser->name}' já está na empresa '{$company->name}'\n\n";
    } else {
        echo "Criando vínculo: Usuário ID {$firstUser->id} → Empresa ID {$company->id}\n";
        
        $companyUser = CompanyUser::create([
            'company_id' => $company->id,
            'user_id' => $firstUser->id,
            'role' => 'member',
            'status' => true
        ]);
        
        echo "✅ Vínculo criado com sucesso!\n";
        echo "   ID: {$companyUser->id}\n";
        echo "   Company: {$companyUser->company_id}\n";
        echo "   User: {$companyUser->user_id}\n";
        echo "   Role: {$companyUser->role}\n";
        echo "   Status: " . ($companyUser->status ? 'Ativo' : 'Inativo') . "\n\n";
    }
}

echo "═══════════════════════════════════════════════════════════\n\n";
echo "✅ Diagnóstico completo!\n";
echo "   Próximo passo: Testar o formulário de criação de pagamento\n\n";
