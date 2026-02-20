<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Teste de integração usando Laravel's HTTP testing capabilities
use Illuminate\Testing\TestResponse;

try {
    echo "[TEST] Testando POST /admin/companies/2/keys com dados completos\n\n";
    
    // Criar um user autenticado
    $user = \App\Models\User::first() ?? \App\Models\User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => bcrypt('password'),
    ]);
    
    echo "[1] User ID: {$user->id}\n";
    
    // Dados do formulário
    $data = [
        'type' => 'simple',
        'description' => 'Credencial de teste',
        'host' => 'https://example.com',
        'login' => 'testuser@example.com',
        'password' => 'senha123',
    ];
    
    echo "[2] Dados a enviar:\n";
    echo json_encode($data, JSON_PRETTY_PRINT) . "\n\n";
    
    // Simular a requisição
    echo "[3] Simulando POST request...\n";
    
    $controller = new \App\Http\Controllers\CompanyKeyController();
    
    // Criar um Request fake
    $request = \Illuminate\Http\Request::create(
        '/admin/companies/2/keys',
        'POST',
        $data
    );
    
    $request->setUserResolver(fn() => $user);
    
    // Criar uma rota fake para o request ter parâmetros de rota
    $route = new \Illuminate\Routing\Route(['POST'], '/admin/companies/{company}/keys', []);
    $route->bind($request);
    
    // Usar reflection para setar os parâmetros diretamente
    $reflection = new ReflectionClass($route);
    $param = $reflection->getProperty('parameters');
    $param->setAccessible(true);
    $param->setValue($route, ['company' => 2]);
    
    $request->setRouteResolver(fn() => $route);
    
    echo "[4] Chamando controller->store()...\n";
    
    $response = $controller->store($request);
    
    echo "\n✓ SUCESSO!\n";
    echo "Response status: " . $response->getStatusCode() . "\n";
    echo "Response location: " . $response->headers->get('Location') . "\n";
    
} catch (\Illuminate\Auth\Access\AuthorizationException $e) {
    echo "\n✗ AUTORIZAÇÃO NEGADA: " . $e->getMessage() . "\n";
} catch (\Illuminate\Validation\ValidationException $e) {
    echo "\n✗ VALIDAÇÃO FALHOU:\n";
    foreach ($e->errors() as $field => $errors) {
        foreach ($errors as $error) {
            echo "  - $field: $error\n";
        }
    }
} catch (\Exception $e) {
    echo "\n✗ ERRO: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    
    if (method_exists($e, 'getTraceAsString')) {
        echo "\nTrace:\n";
        echo $e->getTraceAsString() . "\n";
    }
}
