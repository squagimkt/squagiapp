#!/usr/bin/env php
<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

echo "🔍 ANÁLISE PROFUNDA DO PROBLEMA\n";
echo "========================================\n\n";

// 1. Verificar se o middleware 'auth' está funcionando
echo "1️⃣ Testando Middleware 'auth':\n";
$user = User::find(1);
Auth::setUser($user);

$request = new Request();
$request->setUserResolver(fn() => $user);

// Simular middleware auth
$authMiddleware = new \Illuminate\Auth\Middleware\Authenticate(app('auth'));
try {
    $response = $authMiddleware->handle($request, function($req) {
        return response('OK');
    });
    echo "   ✅ Middleware 'auth' passou\n\n";
} catch (\Exception $e) {
    echo "   ❌ Erro no middleware: " . $e->getMessage() . "\n\n";
}

// 2. Testar autenticação na rota API
echo "2️⃣ Testando Rota API com Middleware 'auth':\n";

// Criar simulação de requisição HTTP
$apiRequest = Request::create('/api/financial/statement', 'GET', [
    'per_page' => 25,
    'page' => 1
]);
$apiRequest->setUserResolver(fn() => $user);

// Passar pelo middleware da API (que é 'auth')
$middleware = new \Illuminate\Auth\Middleware\Authenticate(app('auth'));
try {
    $middleware->handle($apiRequest, function($req) {
        echo "   ✅ Middleware 'auth' passou na API\n";
        return response('OK');
    });
} catch (\Exception $e) {
    echo "   ❌ Erro: " . $e->getMessage() . "\n";
}

// 3. Verificar se o controller consegue acessar o usuário
echo "\n3️⃣ Testando Acesso ao Usuário no Controller:\n";
$controller = new \App\Http\Controllers\Api\FinancialStatementController();
$response = $controller->statement($apiRequest);
$data = json_decode($response->getContent(), true);

echo "   ✅ Status HTTP: " . $response->status() . "\n";
echo "   ✅ Total records: " . $data['total'] . "\n";
echo "   ✅ Data items: " . count($data['data']) . "\n";

// 4. Verificar estrutura de resposta
echo "\n4️⃣ Verificando Estrutura da Resposta:\n";
echo "   ✅ Keys presentes: " . implode(', ', array_keys($data)) . "\n";

$expectedKeys = ['data', 'current_page', 'per_page', 'total', 'last_page'];
foreach ($expectedKeys as $key) {
    $present = isset($data[$key]) ? '✅' : '❌';
    echo "      {$present} {$key}: " . (isset($data[$key]) ? json_encode($data[$key]) : 'FALTANDO') . "\n";
}

// 5. Verificar primeira linha de dados
echo "\n5️⃣ Primeira Linha de Dados:\n";
if ($data['data'] && count($data['data']) > 0) {
    $first = $data['data'][0];
    echo "   Type: " . ($first['type'] ?? 'FALTANDO') . "\n";
    echo "   Description: " . ($first['description'] ?? 'FALTANDO') . "\n";
    echo "   Amount: " . ($first['amount'] ?? 'FALTANDO') . "\n";
    echo "   Date: " . ($first['date'] ?? 'FALTANDO') . "\n";
} else {
    echo "   ❌ Nenhum dado retornado!\n";
}

// 6. Debugar por que Vue pode não estar vendo os dados
echo "\n6️⃣ Debugging Vue Component:\n";
echo "   ✅ URL da API: /api/financial/statement\n";
echo "   ✅ Method: GET\n";
echo "   ✅ Middleware esperado: auth\n";
echo "   ✅ Response format: JSON com data array\n";

// 7. Verificar se há erro de CORS
echo "\n7️⃣ Verificando Possível CORS Issue:\n";
echo "   ℹ️  Se está vendo erro CORS no console, pode ser o problema\n";
echo "   ℹ️  Verifique os headers de resposta no Network tab\n";

// 8. Teste final
echo "\n8️⃣ Teste Final - Resposta Completa:\n";
echo "   Response JSON:\n";
echo "   " . json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

echo "\n========================================\n";
echo "✅ Se tudo passou acima, o problema é no Frontend/Browser\n";
echo "❌ Se algo falhou, o problema é no Backend\n";
