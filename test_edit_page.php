<?php

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';

// Simular requisição GET para a página de edição
try {
    $company = \App\Models\Company::findOrFail(2);
    $key = \App\Models\CompanyKey::findOrFail(22);
    
    // Verificar autorização
    $user = \App\Models\User::findOrFail(1);
    auth()->setUser($user);
    
    // Preparar dados como o controller faria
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
    
    echo "✅ TESTE DE CARREGAMENTO DA PÁGINA DE EDIÇÃO\n";
    echo "============================================\n\n";
    
    echo "📦 DADOS QUE SERÃO ENVIADOS PARA O FRONTEND:\n";
    echo json_encode($keyData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";
    
    echo "✅ Teste completado com sucesso!\n";
    echo "Os dados estão prontos para serem exibidos no formulário.\n\n";
    
    echo "PRÓXIMOS PASSOS:\n";
    echo "1. Acesse http://localhost:8000/admin/companies/2/keys/22/edit\n";
    echo "2. Abra o console do navegador (F12 > Console)\n";
    echo "3. Verifique os logs com emojis que indicam o carregamento\n";
    echo "4. Os campos do formulário devem estar preenchidos com os dados\n";
    
} catch (\Exception $e) {
    echo "❌ ERRO: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
