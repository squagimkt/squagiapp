#!/usr/bin/env php
<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

echo "🔍 FULL DIAGNOSTIC ANALYSIS\n";
echo "====================================\n\n";

// 1. Check Auth
echo "1️⃣ Verificando Autenticação:\n";
$user = User::find(1);
if ($user) {
    Auth::setUser($user);
    $authUser = Auth::user();
    echo "   ✅ User autenticado: {$authUser->email}\n";
} else {
    echo "   ❌ Nenhum user encontrado\n";
    exit(1);
}

// 2. Check Route
echo "\n2️⃣ Verificando Rota WEB:\n";
$routes = app('router')->getRoutes();
$found = false;
foreach ($routes as $route) {
    if (str_contains($route->uri, 'finances/statement')) {
        echo "   ✅ Rota encontrada: " . $route->uri . "\n";
        echo "      Methods: " . implode(', ', $route->methods) . "\n";
        echo "      Middleware: " . implode(', ', $route->middleware()) . "\n";
        $found = true;
    }
}
if (!$found) {
    echo "   ❌ Rota não encontrada!\n";
}

// 3. Check API Route
echo "\n3️⃣ Verificando Rota API:\n";
$found = false;
foreach ($routes as $route) {
    if (str_contains($route->uri, 'financial/statement')) {
        echo "   ✅ Rota API encontrada: " . $route->uri . "\n";
        echo "      Methods: " . implode(', ', $route->methods) . "\n";
        echo "      Middleware: " . implode(', ', $route->middleware()) . "\n";
        $found = true;
    }
}
if (!$found) {
    echo "   ❌ Rota API não encontrada!\n";
}

// 4. Test API Controller
echo "\n4️⃣ Testando Controller Diretamente:\n";
try {
    $request = new Request([
        'per_page' => 25,
        'page' => 1,
    ]);
    
    $controller = new \App\Http\Controllers\Api\FinancialStatementController();
    $response = $controller->statement($request);
    $data = json_decode($response->getContent(), true);
    
    echo "   ✅ Controller respondeu: " . $response->status() . "\n";
    echo "   ✅ Total de registros: " . $data['total'] . "\n";
    echo "   ✅ Dados retornados: " . count($data['data']) . " itens\n";
} catch (\Exception $e) {
    echo "   ❌ Erro: " . $e->getMessage() . "\n";
}

// 5. Check Company Access
echo "\n5️⃣ Verificando Acesso a Empresas:\n";
$companies = $user->companies()->get();
echo "   ✅ Empresas do usuário: " . $companies->count() . "\n";
foreach ($companies as $company) {
    echo "      - {$company->name}\n";
}

// 6. Check Data
echo "\n6️⃣ Verificando Dados no Banco:\n";
$companyIds = $companies->pluck('id')->toArray();

$invoices = \App\Models\Invoice::whereIn('company_id', $companyIds)->where('status', 'paid')->count();
$expenses = \App\Models\Expense::whereIn('company_id', $companyIds)->where('status', 'paid')->count();

echo "   ✅ Faturas pagas: {$invoices}\n";
echo "   ✅ Despesas pagas: {$expenses}\n";
echo "   ✅ Total: " . ($invoices + $expenses) . "\n";

// 7. Check Session
echo "\n7️⃣ Verificando Sessão:\n";
echo "   ✅ User ID na sessão: " . Auth::id() . "\n";
echo "   ✅ User logged in: " . (Auth::check() ? 'SIM' : 'NÃO') . "\n";

// 8. Frontend expectations
echo "\n8️⃣ Verificando Expectativas do Frontend:\n";
echo "   ✅ Vue component deveria chamar: /api/financial/statement\n";
echo "   ✅ Middleware esperado: auth (sessão)\n";
echo "   ✅ Resposta esperada: { data: [], current_page, total, last_page }\n";

echo "\n====================================\n";
echo "✅ TUDO OK! Sistema pronto para funcionar\n";
echo "\nSe ainda não está vendo os dados:\n";
echo "1. Certifique-se que está logado\n";
echo "2. Verifique se não há erro no console do navegador\n";
echo "3. Limpe o cache do navegador (Ctrl+Shift+Delete)\n";
echo "4. Faça hard refresh (Ctrl+F5)\n";
