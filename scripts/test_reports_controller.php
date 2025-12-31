<?php
/**
 * Script para testar o ReportsController com filtros dinâmicos
 */

// Carregar o autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Criar a aplicação Laravel
$app = require_once __DIR__ . '/../bootstrap/app.php';

// Fazer boot da aplicação
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\Admin\ReportsController;
use Illuminate\Http\Request;
use Carbon\Carbon;

// Autenticar um usuário
auth()->loginUsingId(1);

echo "\n=== Teste do ReportsController com Filtros Dinâmicos ===\n\n";
echo "Usuário: " . auth()->user()->email . "\n";
echo "Company: " . (auth()->user()->company?->name ?? 'Admin do Sistema') . "\n";
echo "Company ID: " . (auth()->user()->company_id ?? 'null') . "\n\n";

// Teste 1: Filtro para Janeiro
echo "TESTE 1: Janeiro 2025\n";
echo "=====================\n";
$request = new Request([
    'start_date' => '2025-01-01',
    'end_date' => '2025-01-31'
]);

try {
    $controller = new ReportsController();
    
    // Usar reflection para chamar o método index
    $method = new \ReflectionMethod($controller, 'index');
    $result = $method->invoke($controller, $request);
    
    // Se é uma Inertia response
    if ($result instanceof \Inertia\Response) {
        $reflection = new \ReflectionClass($result);
        
        // Tentar acessar a propriedade props
        $propsProperty = null;
        foreach ($reflection->getProperties() as $prop) {
            if ($prop->getName() === 'props') {
                $propsProperty = $prop;
                break;
            }
        }
        
        if ($propsProperty) {
            $propsProperty->setAccessible(true);
            $props = $propsProperty->getValue($result);
            
            echo "✅ Controller executado com sucesso!\n";
            echo "Filtros retornados:\n";
            echo "  - start_date: " . ($props['filters']['start_date'] ?? 'N/A') . "\n";
            echo "  - end_date: " . ($props['filters']['end_date'] ?? 'N/A') . "\n";
            echo "KPIs:\n";
            echo "  - Receita Total: R$ " . number_format($props['kpis']['totalRevenue'] ?? 0, 2, ',', '.') . "\n";
            echo "  - Despesa Total: R$ " . number_format($props['kpis']['totalExpense'] ?? 0, 2, ',', '.') . "\n";
            echo "  - Lucro Líquido: R$ " . number_format($props['kpis']['profit'] ?? 0, 2, ',', '.') . "\n";
            echo "  - Margem: " . ($props['kpis']['profitMarginPercent'] ?? 0) . "%\n";
            echo "Dados agregados:\n";
            echo "  - Comparativos: " . count($props['monthlyComparison'] ?? []) . " períodos\n";
            echo "  - Clientes top: " . count($props['topClients'] ?? []) . " clientes\n";
            echo "  - Despesas top: " . count($props['topExpenses'] ?? []) . " despesas\n";
        } else {
            echo "⚠️ Não foi possível acessar a propriedade props\n";
        }
    } else {
        echo "⚠️ Resposta não é Inertia\n";
    }
} catch (Exception $e) {
    echo "❌ Erro ao executar controller:\n";
    echo "  " . $e->getMessage() . "\n";
    echo "  Arquivo: " . $e->getFile() . ":" . $e->getLine() . "\n";
}

// Teste 2: Filtro para Este Mês
echo "\n\nTESTE 2: Este Mês\n";
echo "=================\n";
$now = Carbon::now();
$request = new Request([
    'start_date' => $now->copy()->startOfMonth()->format('Y-m-d'),
    'end_date' => $now->copy()->endOfMonth()->format('Y-m-d')
]);

try {
    $controller = new ReportsController();
    $method = new \ReflectionMethod($controller, 'index');
    $result = $method->invoke($controller, $request);
    
    if (method_exists($result, 'getProps')) {
        $props = $result->getProps();
        echo "✅ Controller executado com sucesso!\n";
        echo "Período: " . $props['filters']['start_date'] . " a " . $props['filters']['end_date'] . "\n";
        echo "KPIs:\n";
        echo "  - Receita Total: R$ " . number_format($props['kpis']['totalRevenue'] ?? 0, 2, ',', '.') . "\n";
        echo "  - Despesa Total: R$ " . number_format($props['kpis']['totalExpense'] ?? 0, 2, ',', '.') . "\n";
        echo "  - Lucro Líquido: R$ " . number_format($props['kpis']['profit'] ?? 0, 2, ',', '.') . "\n";
    } else {
        echo "⚠️ Resposta não é Inertia\n";
    }
} catch (Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
}

// Teste 3: Filtro para Últimos 30 Dias
echo "\n\nTESTE 3: Últimos 30 Dias\n";
echo "========================\n";
$now = Carbon::now();
$request = new Request([
    'start_date' => $now->copy()->subDays(30)->format('Y-m-d'),
    'end_date' => $now->format('Y-m-d')
]);

try {
    $controller = new ReportsController();
    $method = new \ReflectionMethod($controller, 'index');
    $result = $method->invoke($controller, $request);
    
    if (method_exists($result, 'getProps')) {
        $props = $result->getProps();
        echo "✅ Controller executado com sucesso!\n";
        echo "Período: " . $props['filters']['start_date'] . " a " . $props['filters']['end_date'] . "\n";
        echo "Granularidade: " . ($props['granularity'] ?? 'N/A') . "\n";
        echo "KPIs:\n";
        echo "  - Receita Total: R$ " . number_format($props['kpis']['totalRevenue'] ?? 0, 2, ',', '.') . "\n";
        echo "  - Despesa Total: R$ " . number_format($props['kpis']['totalExpense'] ?? 0, 2, ',', '.') . "\n";
    } else {
        echo "⚠️ Resposta não é Inertia\n";
    }
} catch (Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
}

echo "\n=== Testes Concluídos ===\n\n";
