<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Atualizar Service 7 para waiting_payment
$service = \App\Models\Service::find(7);
if ($service) {
    $service->update(['status' => 'waiting_payment']);
    echo "✅ Service 7 atualizada!\n";
    echo "  ID: " . $service->id . "\n";
    echo "  Status: " . $service->status . "\n";
    echo "  Company ID: " . $service->company_id . "\n";
} else {
    echo "❌ Service 7 não encontrada\n";
}

// Testar JSON endpoint
echo "\n📋 Testando endpoint com company_id = 1:\n";
$services = \App\Models\Service::where('company_id', 1)
    ->where('status', 'waiting_payment')
    ->select(['id', 'company_id', 'status', 'type', 'created_at'])
    ->with('logoDetails:id,service_id,priority')
    ->get()
    ->map(function ($service) {
        return [
            'id' => $service->id,
            'company_id' => $service->company_id,
            'status' => $service->status,
            'type' => $service->type,
            'description' => $service->logoDetails?->priority ?? 'Sem prioridade',
            'created_at' => $service->created_at,
        ];
    });

echo json_encode($services, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
?>
