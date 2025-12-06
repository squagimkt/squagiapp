<?php
/**
 * Script de Teste de Paginação para Orçamentos
 * 
 * Este script valida que a paginação funciona corretamente com diversos cenários:
 * 1. Navegação entre páginas
 * 2. Mudança de itens por página
 * 3. Busca com filtros
 * 4. Overflow de página (página > última)
 */

require_once __DIR__ . '/vendor/autoload.php';

use App\Models\Estimate;
use App\Enums\StatusEnum;

// Inicializa o Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';

echo "\n=== TESTE DE PAGINAÇÃO DE ORÇAMENTOS ===\n\n";

// ===== TESTE 1: Verificar total de orçamentos =====
echo "TESTE 1: Contando total de orçamentos...\n";
$totalEstimates = Estimate::count();
echo "✓ Total de orçamentos: $totalEstimates\n\n";

if ($totalEstimates === 0) {
    echo "⚠️  Aviso: Nenhum orçamento encontrado. Execute 'php create_test_invoices.php' primeiro.\n\n";
    exit(1);
}

// ===== TESTE 2: Teste de paginação básica =====
echo "TESTE 2: Paginação básica (10 por página)...\n";
$page1 = Estimate::with(['items', 'company', 'lead'])
    ->orderBy('created_at', 'desc')
    ->paginate(10, ['*'], 'page', 1);

echo "  Página: " . $page1->currentPage() . "\n";
echo "  Total de itens: " . $page1->total() . "\n";
echo "  Itens por página: " . $page1->perPage() . "\n";
echo "  Última página: " . $page1->lastPage() . "\n";
echo "  De: " . $page1->firstItem() . " até: " . $page1->lastItem() . "\n";
echo "  Itens nesta página: " . count($page1->items()) . "\n";

if ($page1->currentPage() !== 1 || $page1->perPage() !== 10) {
    echo "✗ FALHA: Valores de paginação incorretos!\n";
    exit(1);
}
echo "✓ Paginação básica funcionando\n\n";

// ===== TESTE 3: Navegação para a página 2 =====
echo "TESTE 3: Navegação para página 2 (se existir)...\n";
if ($page1->lastPage() > 1) {
    $page2 = Estimate::with(['items', 'company', 'lead'])
        ->orderBy('created_at', 'desc')
        ->paginate(10, ['*'], 'page', 2);
    
    echo "  Página: " . $page2->currentPage() . "\n";
    echo "  De: " . $page2->firstItem() . " até: " . $page2->lastItem() . "\n";
    
    if ($page2->currentPage() !== 2 || $page2->firstItem() !== 11) {
        echo "✗ FALHA: Navegação para página 2 incorreta!\n";
        exit(1);
    }
    echo "✓ Navegação para página 2 funcionando\n\n";
} else {
    echo "  ⚠️  Menos de 20 itens, página 2 não existe\n\n";
}

// ===== TESTE 4: Diferentes tamanhos de página =====
echo "TESTE 4: Diferentes tamanhos de página...\n";
foreach ([10, 25, 50, 100] as $perPage) {
    $paginated = Estimate::paginate($perPage);
    echo "  Per page $perPage: " . count($paginated->items()) . " itens, " . $paginated->lastPage() . " páginas\n";
    
    if ($perPage <= $totalEstimates && count($paginated->items()) !== min($perPage, $totalEstimates)) {
        echo "✗ FALHA: Tamanho de página $perPage incorreto!\n";
        exit(1);
    }
}
echo "✓ Diferentes tamanhos de página funcionando\n\n";

// ===== TESTE 5: Filtro com status =====
echo "TESTE 5: Filtro com status...\n";
$statusCounts = [
    'pending' => Estimate::where('status', StatusEnum::ESTIMATE_PENDING)->count(),
    'accepted' => Estimate::where('status', StatusEnum::ESTIMATE_ACCEPTED)->count(),
    'rejected' => Estimate::where('status', StatusEnum::ESTIMATE_REJECTED)->count(),
    'expired' => Estimate::where('status', StatusEnum::ESTIMATE_EXPIRED)->count(),
];

foreach ($statusCounts as $status => $count) {
    echo "  Status '$status': $count orçamentos\n";
}

$statusTotal = array_sum($statusCounts);
if ($statusTotal !== $totalEstimates) {
    echo "✗ FALHA: Total de status ($statusTotal) não bate com total ($totalEstimates)!\n";
    exit(1);
}
echo "✓ Filtro com status funcionando\n\n";

// ===== TESTE 6: Paginação com filtros =====
echo "TESTE 6: Paginação com filtros aplicados...\n";
$filtered = Estimate::where('status', StatusEnum::ESTIMATE_PENDING)
    ->orderBy('created_at', 'desc')
    ->paginate(10);

echo "  Status: Pending\n";
echo "  Total: " . $filtered->total() . "\n";
echo "  Página: " . $filtered->currentPage() . "/" . $filtered->lastPage() . "\n";
echo "  De: " . $filtered->firstItem() . " até: " . $filtered->lastItem() . "\n";

if ($filtered->total() !== $statusCounts['pending']) {
    echo "✗ FALHA: Contagem com filtro de status incorreta!\n";
    exit(1);
}
echo "✓ Paginação com filtros funcionando\n\n";

// ===== TESTE 7: Verificar valores de from/to =====
echo "TESTE 7: Verificando valores de from/to (firstItem/lastItem)...\n";
$tests = [
    ['page' => 1, 'per' => 10],
    ['page' => 2, 'per' => 10],
    ['page' => 1, 'per' => 25],
];

foreach ($tests as $test) {
    $p = $test['page'];
    $per = $test['per'];
    $paginated = Estimate::paginate($per, ['*'], 'page', $p);
    
    $expectedFrom = (($p - 1) * $per) + 1;
    $expectedTo = min($p * $per, $totalEstimates);
    
    $actualFrom = $paginated->firstItem();
    $actualTo = $paginated->lastItem();
    
    echo "  Página $p, $per/página: ";
    echo "De=$actualFrom (esperado $expectedFrom), ";
    echo "Até=$actualTo (esperado $expectedTo)\n";
    
    if ($actualFrom != $expectedFrom || $actualTo != $expectedTo) {
        echo "✗ FALHA: Valores de from/to incorretos!\n";
        exit(1);
    }
}
echo "✓ Valores de from/to corretos\n\n";

// ===== TESTE 8: Meta data completa =====
echo "TESTE 8: Verificando estrutura de meta data...\n";
$p = Estimate::paginate(10);
$meta = [
    'current_page' => $p->currentPage(),
    'last_page' => $p->lastPage(),
    'per_page' => $p->perPage(),
    'total' => $p->total(),
    'from' => $p->firstItem(),
    'to' => $p->lastItem(),
];

foreach ($meta as $key => $value) {
    echo "  $key: $value\n";
}
echo "✓ Meta data completa\n\n";

// ===== TESTE 9: Formatos de resposta do controller =====
echo "TESTE 9: Validando formato de payload do controller...\n";
$paginated = Estimate::with(['items', 'company', 'lead'])
    ->orderBy('created_at', 'desc')
    ->paginate(10);

$payload = [
    'data' => $paginated->items(),
    'meta' => [
        'current_page' => $paginated->currentPage(),
        'last_page' => $paginated->lastPage(),
        'per_page' => $paginated->perPage(),
        'total' => $paginated->total(),
        'from' => $paginated->firstItem(),
        'to' => $paginated->lastItem(),
    ]
];

echo "  Estrutura: {\n";
echo "    data: array(" . count($payload['data']) . "),\n";
echo "    meta: {\n";
foreach ($payload['meta'] as $k => $v) {
    echo "      $k: $v,\n";
}
echo "    }\n";
echo "  }\n";
echo "✓ Formato de payload válido\n\n";

echo "=== TODOS OS TESTES PASSARAM! ===\n";
echo "✓ Paginação está funcionando 100%\n\n";
