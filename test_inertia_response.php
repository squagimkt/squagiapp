<?php

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Autenticar
auth()->setUser(\App\Models\User::find(1));

// Mock request
$request = app('Illuminate\Http\Request')::create('/admin/companies/2/keys/22/edit', 'GET');

// Chamar o controller
$controller = app('App\Http\Controllers\CompanyKeyController');
$company = \App\Models\Company::find(2);
$key = \App\Models\CompanyKey::find(22);

// Chamar o método edit
$response = $controller->edit($company, $key);

echo "=== INERTIA RESPONSE ===\n";
echo "Response class: " . get_class($response) . "\n";

// Se for Inertia response, pega os props
if ($response instanceof \Inertia\Response) {
    $props = $response->getData();
    echo "\nProps enviadas:\n";
    foreach ($props as $key => $value) {
        echo "  $key: " . (is_array($value) ? json_encode($value) : $value) . "\n";
    }
    
    // Verificar se 'key' está presente
    if (array_key_exists('key', $props)) {
        echo "\n✅ 'key' foi encontrado nos props\n";
        echo "Valor: " . json_encode($props['key'], JSON_PRETTY_PRINT) . "\n";
    } else {
        echo "\n❌ 'key' NÃO foi encontrado nos props\n";
        echo "Keys disponíveis: " . implode(', ', array_keys($props)) . "\n";
    }
}
