<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Http\Request;

// Autenticar
auth()->loginUsingId(1);

echo "=== TESTE API ===\n";
echo "Usuário: " . auth()->user()->email . "\n\n";

// Criar request
$request = Request::create('/api/financial/statement?start_date=2026-01-01&end_date=2026-01-31&per_page=25&page=1', 'GET');

try {
    $response = app('router')->dispatch($request);
    echo "Status: " . $response->status() . "\n";
    
    $content = $response->content();
    $data = json_decode($content, true);
    
    echo "Response:\n";
    echo json_encode($data, JSON_PRETTY_PRINT) . "\n";
} catch (\Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
