<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Simular uma requisição HTTP real
try {
    echo "[TEST] Simulando requisição HTTP POST\n\n";
    
    // Dados do formulário
    $formData = [
        'type' => 'simple',
        'description' => 'Teste via HTTP simulado',
        'host' => 'https://example.com',
        'login' => 'testuser@example.com', 
        'password' => 'testpass123',
    ];
    
    // Criar um request fake
    $request = \Illuminate\Http\Request::create(
        '/admin/companies/2/keys',
        'POST',
        $formData,
        [],
        [],
        ['HTTP_ACCEPT' => 'application/json'],
        json_encode($formData)
    );
    
    // Set o usuário e rota
    $user = \App\Models\User::find(1);
    $request->setUserResolver(fn() => $user);
    $request->setRouteResolver(function () {
        return \Illuminate\Routing\Route::create(['GET', 'POST'], '/admin/companies/{company}/keys');
    });
    
    echo "[1] Request data:\n";
    echo json_encode($request->all(), JSON_PRETTY_PRINT) . "\n\n";
    
    echo "[2] Creating FormRequest instance...\n";
    
    // Instanciar o FormRequest e validar
    $formRequest = new \App\Http\Requests\StoreCompanyKeyRequest();
    $formRequest->setContainer($app);
    $formRequest->setRedirector($app['redirect']);
    $formRequest->setErrorBag($app['Illuminate\Share\Bag']);
    
    // Merge manual dos dados
    $formRequest->merge($request->all());
    
    // Fazer o input() funcionar
    $reflection = new ReflectionClass($formRequest);
    $method = $reflection->getMethod('getInputSource');
    $method->setAccessible(true);
    
    echo "[3] Testing input('type'):\n";
    echo "Type via input(): " . ($formRequest->input('type') ?? 'NULL') . "\n\n";
    
    echo "[4] Getting rules:\n";
    $rules = $formRequest->rules();
    echo "Rules: " . json_encode($rules, JSON_PRETTY_PRINT) . "\n\n";
    
    echo "[5] Checking if type-specific rules are present:\n";
    if (isset($rules['host'])) {
        echo "✓ host rule: " . $rules['host'] . "\n";
    } else {
        echo "✗ host rule NOT FOUND\n";
    }
    
    if (isset($rules['login'])) {
        echo "✓ login rule: " . $rules['login'] . "\n";
    } else {
        echo "✗ login rule NOT FOUND\n";
    }
    
    if (isset($rules['password'])) {
        echo "✓ password rule: " . $rules['password'] . "\n";
    } else {
        echo "✗ password rule NOT FOUND\n";
    }
    
} catch (\Exception $e) {
    echo "\n✗ ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "\nTrace:\n" . $e->getTraceAsString() . "\n";
}
