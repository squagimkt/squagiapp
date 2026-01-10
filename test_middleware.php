#!/usr/bin/env php
<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;

echo "🔍 Testando Auth Middleware\n";
echo "==========================================\n\n";

// 1. Testar se o middleware existe
echo "1️⃣ Verificando middlewares disponíveis:\n";
$router = app('router');
$middlewares = app('router')->getMiddlewareGroups();
echo "   Middleware groups: " . implode(', ', array_keys($middlewares)) . "\n";

// 2. Verificar guard web
echo "\n2️⃣ Verificando guardsonfigurados:\n";
$guards = config('auth.guards');
foreach (array_keys($guards) as $guard) {
    echo "   - {$guard}\n";
}

// 3. Verificar autenticação manualmente
echo "\n3️⃣ Testando autenticação:\n";
$user = User::find(1);
Auth::setUser($user);

echo "   User: " . Auth::user()->email . "\n";
echo "   ID: " . Auth::id() . "\n";
echo "   Check: " . (Auth::check() ? 'YES' : 'NO') . "\n";

// 4. Criar requisição simulada
echo "\n4️⃣ Simulando requisição HTTP:\n";
$request = Request::create('/api/financial/statement', 'GET', [
    'per_page' => 25,
    'page' => 1
]);

// Tentar passar pelo middleware auth:web
echo "   Testando middleware 'auth:web'...\n";

// Get the middleware instance
$guard = 'web';
$guards = ['web'];

$authenticate = new \Illuminate\Auth\Middleware\Authenticate(app('auth'));

try {
    $response = $authenticate->handle($request, function($req) {
        echo "   ✅ Passou pelo middleware!\n";
        // Agora simular o controller
        return \App\Http\Controllers\Api\FinancialStatementController::class;
    }, 'web');
    
    echo "   ✅ Response gerado\n";
} catch (\Exception $e) {
    echo "   ❌ Erro: " . $e->getMessage() . "\n";
}

echo "\n==========================================\n";
echo "✅ Middleware test complete\n";
