<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Test Service 7
$service = \App\Models\Service::find(7);
if ($service) {
    echo "✅ Service 7 encontrada:\n";
    echo "  ID: " . $service->id . "\n";
    echo "  Company ID: " . $service->company_id . "\n";
    echo "  Status: " . $service->status . "\n";
    echo "  Description: " . $service->description . "\n";
    echo "  Created: " . $service->created_at . "\n";
} else {
    echo "❌ Service 7 não encontrada\n";
}

// Test Service JSON endpoint
echo "\n📋 Testando endpoint /admin/services/json com company_id da service 7:\n";
if ($service && $service->company_id) {
    $allServicesForCompany = \App\Models\Service::where('company_id', $service->company_id)
        ->where('status', 'waiting_payment')
        ->select(['id', 'company_id', 'description', 'status', 'value', 'created_at'])
        ->get();
    
    echo "  Serviços com status 'waiting_payment' para empresa " . $service->company_id . ":\n";
    foreach ($allServicesForCompany as $s) {
        echo "    - ID: {$s->id}, Status: {$s->status}, Desc: {$s->description}\n";
    }
    
    if ($allServicesForCompany->isEmpty()) {
        echo "  ⚠️ Nenhum serviço encontrado com status 'waiting_payment'\n";
    }
}
?>
