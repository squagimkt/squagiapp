<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\ActivityLog;
use Illuminate\Http\Request;

echo "=== VERIFICAÇÃO COMPLETA DO SISTEMA DE LOGS ===\n\n";

// 1. Verificar se existem logs
echo "1. VERIFICAÇÃO DE DADOS\n";
$count = ActivityLog::count();
echo "   Total de logs: $count\n";

if ($count === 0) {
    echo "   ❌ ERRO: Não há logs no banco de dados!\n\n";
    exit;
}

// 2. Verificar dados de um log
echo "\n2. DADOS DE UM LOG\n";
$log = ActivityLog::with(['user', 'company', 'changes', 'meta'])->first();
if ($log) {
    echo "   ID: " . $log->id . "\n";
    echo "   Ação: " . $log->action . "\n";
    echo "   Categoria: " . $log->category . "\n";
    echo "   User Type: " . $log->user_type . "\n";
    echo "   Descrição: " . substr($log->description, 0, 50) . "\n";
    if ($log->user) {
        echo "   Usuario: " . $log->user->first_name . " " . $log->user->last_name . "\n";
    }
}

// 3. Testar filtros
echo "\n3. TESTES DE FILTROS\n";

$filters = [
    'action=created' => ActivityLog::where('action', 'created')->count(),
    'action=updated' => ActivityLog::where('action', 'updated')->count(),
    'action=deleted' => ActivityLog::where('action', 'deleted')->count(),
    'user_type=user' => ActivityLog::where('user_type', 'user')->count(),
    'user_type=system' => ActivityLog::where('user_type', 'system')->count(),
    'category=usuarios' => ActivityLog::where('category', 'usuarios')->count(),
];

foreach ($filters as $filter => $result) {
    echo "   $filter: $result registros\n";
}

// 4. Testar perPage
echo "\n4. TESTES DE PAGINAÇÃO\n";
$pages = [10, 25, 50, 100];
foreach ($pages as $perPage) {
    $paginated = ActivityLog::paginate($perPage);
    echo "   perPage=$perPage: " . $paginated->count() . " itens (total: " . $paginated->total() . " em " . $paginated->lastPage() . " páginas)\n";
}

// 5. Simular requisição com filtros
echo "\n5. SIMULAÇÃO DE REQUISIÇÃO COM FILTROS\n";
$query = ActivityLog::query();

// Aplicar filtros como faria o controller
if ('created') { // simulando um filtro
    $query->where('action', 'created');
}

$perPage = 10;
$results = $query->with(['user', 'company', 'changes', 'meta'])
    ->orderBy('created_at', 'desc')
    ->paginate($perPage);

echo "   Resultados com action=created e perPage=10:\n";
echo "   - Registros retornados: " . $results->count() . "\n";
echo "   - Total de páginas: " . $results->lastPage() . "\n";
echo "   - Página atual: " . $results->currentPage() . "\n";

// 6. Verificar Model ActivityLog
echo "\n6. VERIFICAÇÃO DO MODEL\n";
$model = new ActivityLog();
echo "   Tabela: " . $model->getTable() . "\n";
echo "   Colunas: " . implode(', ', $model->getFillable()) . "\n";

// 7. Rota
echo "\n7. VERIFICAÇÃO DE ROTAS\n";
echo "   Rotas devem estar em: routes/web.php\n";
echo "   - GET /admin/logs (index)\n";
echo "   - GET /admin/logs/{id} (show)\n";

echo "\n✅ VERIFICAÇÃO COMPLETA\n";
