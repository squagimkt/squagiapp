<?php

// Teste 1: Verificar se os dados estão sendo retornados corretamente
echo "=== TESTE COMPLETO DO SISTEMA DE LOGS ===\n\n";

$logsPath = __DIR__ . '/app/Models/ActivityLog.php';
$controllerPath = __DIR__ . '/app/Http/Controllers/Admin/ActivityLogController.php';
$indexVuePath = __DIR__ . '/resources/js/pages/admin/activity-logs/index.vue';
$showVuePath = __DIR__ . '/resources/js/pages/admin/activity-logs/show.vue';

// Verificar se todos os arquivos existem
echo "✓ Verificando arquivos...\n";
$files = [
    'Model' => $logsPath,
    'Controller' => $controllerPath,
    'Index Vue' => $indexVuePath,
    'Show Vue' => $showVuePath,
];

foreach ($files as $name => $path) {
    if (file_exists($path)) {
        echo "  ✓ {$name}: Existe\n";
    } else {
        echo "  ✗ {$name}: NÃO ENCONTRADO\n";
    }
}

echo "\n✓ Verificando conteúdo crítico...\n";

// Verificar index.vue
$indexVueContent = file_get_contents($indexVuePath);
if (strpos($indexVueContent, 'router.visit(route(') !== false) {
    echo "  ✓ Index Vue: router.visit() encontrado\n";
} else {
    echo "  ✗ Index Vue: router.visit() NÃO encontrado\n";
}

if (strpos($indexVueContent, 'buildQuery()') !== false) {
    echo "  ✓ Index Vue: buildQuery() encontrado\n";
} else {
    echo "  ✗ Index Vue: buildQuery() NÃO encontrado\n";
}

if (strpos($indexVueContent, '@change="search()"') !== false) {
    echo "  ✓ Index Vue: @change=search() encontrado\n";
} else {
    echo "  ✗ Index Vue: @change=search() NÃO encontrado\n";
}

// Verificar controller
$controllerContent = file_get_contents($controllerPath);
if (strpos($controllerContent, "'query' => \$request->all()") !== false) {
    echo "  ✓ Controller: retorna 'query' com todos os parâmetros\n";
} else {
    echo "  ✗ Controller: NÃO retorna 'query' com todos os parâmetros\n";
}

if (strpos($controllerContent, "->paginate(\$perPage)") !== false) {
    echo "  ✓ Controller: usa perPage dinamicamente\n";
} else {
    echo "  ✗ Controller: NÃO usa perPage dinamicamente\n";
}

// Verificar rotas
$webRoutesContent = file_get_contents(__DIR__ . '/routes/web.php');
if (preg_match("/Route::get\('\/logs\/\{id\}'.*ActivityLogController.*'show'\)/", $webRoutesContent)) {
    echo "  ✓ Routes: Rota show usa {id}\n";
} else {
    echo "  ✗ Routes: Rota show NÃO usa {id}\n";
}

echo "\n✓ Teste completo!\n";
echo "\nPróximas ações:\n";
echo "1. Iniciar servidor: php artisan serve\n";
echo "2. Acessar: http://localhost:8000/admin/logs\n";
echo "3. Testar filtros: mudar valores e verificar se table atualiza\n";
echo "4. Testar Ver button: clicar em Ver para ir para a página de detalhes\n";
echo "5. Testar URL: verificar se URL atualiza com os parâmetros de filtro\n";
echo "6. Testar paginação: mudar perPage e clicar em próximas páginas\n";
