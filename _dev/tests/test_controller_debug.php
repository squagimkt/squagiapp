<?php

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Company;
use App\Http\Controllers\CompanyKeyController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "TEST: Simular requisição GET /admin/companies/2/keys/create\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

try {
    // Get company
    $company = Company::findOrFail(2);
    echo "✓ Empresa carregada: {$company->name} (ID: {$company->id})\n";
    
    // Create request
    $request = Request::create('/admin/companies/2/keys/create', 'GET');
    $request->setUserResolver(function () {
        return auth()->user();
    });
    
    // Get controller
    $controller = new CompanyKeyController();
    
    // Try to call create method
    echo "ℹ Chamando CompanyKeyController->create()...\n\n";
    
    $response = $controller->create($company);
    
    echo "✓ Resposta retornada com sucesso\n";
    echo "✓ Tipo de resposta: " . class_basename(get_class($response)) . "\n";
    
    if (method_exists($response, 'props')) {
        echo "\n✓ Props da view:\n";
        $props = $response->props($request);
        foreach ($props as $key => $value) {
            if (is_array($value) || is_object($value)) {
                echo "  - $key: " . gettype($value) . "\n";
            } else {
                echo "  - $key: " . (is_string($value) ? substr($value, 0, 50) : $value) . "\n";
            }
        }
    }
    
    echo "\n✓ TESTE PASSOU - Controller funcionando\n";
    
} catch (\Exception $e) {
    echo "✗ ERRO ao executar controller:\n";
    echo "  " . $e->getMessage() . "\n";
    echo "  Arquivo: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "\nStack trace:\n";
    echo $e->getTraceAsString();
}

echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
