<?php

/**
 * Script para testar se o FinancialStatementController está funcionando corretamente
 * Execute: php artisan tinker --file=test_statement_controller.php
 * Ou: php test_statement_controller.php (se artisan rodar como CLI)
 */

use App\Http\Controllers\Admin\FinancialStatementController;
use Illuminate\Http\Request;

echo "\n=== Teste FinancialStatementController ===\n";

try {
    // Simular um usuário autenticado
    $user = \App\Models\User::whereHas('companies')->first();
    
    if (!$user) {
        echo "❌ Nenhum usuário com empresas encontrado.\n";
        die;
    }
    
    echo "✅ Usuário encontrado: {$user->email}\n";
    echo "📊 Empresas do usuário: " . $user->companies->count() . "\n";
    
    // Simular request
    $controller = new FinancialStatementController();
    $request = Request::create('/admin/finances/statement', 'GET');
    
    // Auth do usuário
    auth()->login($user);
    
    // Chamar o método index
    echo "\n🔄 Chamando controller->index()...\n";
    $response = $controller->index($request);
    
    echo "\n✅ Controller respondeu com sucesso!\n";
    echo "📝 Resposta:\n";
    
    // A resposta será uma Inertia render
    if ($response) {
        echo "✅ Inertia::render() foi chamado\n";
    }
    
} catch (\Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
    echo "📍 File: " . $e->getFile() . ":" . $e->getLine() . "\n";
}

echo "\n=== Fim do teste ===\n";
