<?php
/**
 * Script final de validação completa dos filtros dinâmicos
 */

require_once __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\Admin\ReportsController;
use Illuminate\Http\Request;
use Carbon\Carbon;

auth()->loginUsingId(1);

echo "\n";
echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║   VALIDAÇÃO COMPLETA DOS FILTROS DINÂMICOS DE RELATÓRIOS      ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n\n";

$testes = [
    [
        'nome' => 'HOJE',
        'start' => Carbon::now()->startOfDay(),
        'end' => Carbon::now()->endOfDay(),
    ],
    [
        'nome' => 'ESTA SEMANA',
        'start' => Carbon::now()->startOfWeek(),
        'end' => Carbon::now()->endOfWeek(),
    ],
    [
        'nome' => 'ESTE MÊS',
        'start' => Carbon::now()->startOfMonth(),
        'end' => Carbon::now()->endOfMonth(),
    ],
    [
        'nome' => 'ÚLTIMOS 7 DIAS',
        'start' => Carbon::now()->subDays(7),
        'end' => Carbon::now(),
    ],
    [
        'nome' => 'ÚLTIMOS 30 DIAS',
        'start' => Carbon::now()->subDays(30),
        'end' => Carbon::now(),
    ],
    [
        'nome' => 'JANEIRO 2025',
        'start' => Carbon::parse('2025-01-01'),
        'end' => Carbon::parse('2025-01-31'),
    ],
];

$totalTestesOk = 0;
$totalTestesFalha = 0;

foreach ($testes as $teste) {
    echo "Teste: {$teste['nome']}\n";
    echo str_repeat('─', 64) . "\n";
    
    $request = new Request([
        'start_date' => $teste['start']->format('Y-m-d'),
        'end_date' => $teste['end']->format('Y-m-d'),
    ]);
    
    try {
        $controller = new ReportsController();
        $method = new \ReflectionMethod($controller, 'index');
        $result = $method->invoke($controller, $request);
        
        if ($result instanceof \Inertia\Response) {
            $reflection = new \ReflectionClass($result);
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
                
                echo "✅ Status: SUCESSO\n";
                echo "📅 Período: {$props['filters']['start_date']} a {$props['filters']['end_date']}\n";
                echo "🎯 Granularidade: " . ($props['granularity'] ?? 'N/A') . "\n";
                echo "💰 KPIs:\n";
                echo "   • Receita: R$ " . number_format($props['kpis']['totalRevenue'] ?? 0, 2, ',', '.') . "\n";
                echo "   • Despesa: R$ " . number_format($props['kpis']['totalExpense'] ?? 0, 2, ',', '.') . "\n";
                echo "   • Lucro: R$ " . number_format($props['kpis']['profit'] ?? 0, 2, ',', '.') . "\n";
                echo "   • Margem: " . ($props['kpis']['profitMarginPercent'] ?? 0) . "%\n";
                echo "📊 Dados:\n";
                echo "   • Períodos: " . count($props['monthlyComparison'] ?? []) . "\n";
                echo "   • Top Clientes: " . count($props['topClients'] ?? []) . "\n";
                echo "   • Top Despesas: " . count($props['topExpenses'] ?? []) . "\n";
                
                $totalTestesOk++;
            } else {
                echo "❌ Status: FALHA - Props não acessível\n";
                $totalTestesFalha++;
            }
        } else {
            echo "❌ Status: FALHA - Não é Inertia Response\n";
            $totalTestesFalha++;
        }
    } catch (Exception $e) {
        echo "❌ Status: ERRO\n";
        echo "   Mensagem: " . $e->getMessage() . "\n";
        $totalTestesFalha++;
    }
    
    echo "\n";
}

echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║ RESUMO DOS TESTES                                              ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n";
echo "Total de Testes: " . count($testes) . "\n";
echo "✅ Sucessos: $totalTestesOk\n";
echo "❌ Falhas: $totalTestesFalha\n";

if ($totalTestesFalha === 0) {
    echo "\n🎉 TODOS OS TESTES PASSARAM COM SUCESSO!\n\n";
} else {
    echo "\n⚠️  ALGUNS TESTES FALHARAM. REVISAR ACIMA.\n\n";
}
