<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🔍 Debugando ServiceObserver:\n\n";

// Testar criação
echo "1️⃣ Criando Service com status 'waiting_payment'...\n";
$company = \App\Models\Company::first();
$service = \App\Models\Service::create([
    'company_id' => $company->id,
    'user_id' => 1,
    'type' => 'logo',
    'status' => 'waiting_payment',
]);

$logo = \App\Models\ServiceLogo::create([
    'service_id' => $service->id,
    'type' => 'development',
    'status' => 'pending',
    'priority' => 'high',
]);

echo "   Service: ID " . $service->id . ", Status: " . $service->status . "\n";
echo "   Logo: ID " . $logo->id . ", Status: " . $logo->status . "\n\n";

// Recarregar e verificar logo
$service->load('logoDetails');
$logo->refresh();
echo "2️⃣ Verificando se logo foi sincronizado...\n";
echo "   Logo Status (before refresh): " . $logo->status . "\n";
echo "   Has LogoDetails: " . ($service->logoDetails ? 'YES' : 'NO') . "\n";
if ($service->logoDetails) {
    echo "   LogoDetails Status: " . $service->logoDetails->status . "\n";
}
echo "\n";

// Atualizar Service
echo "3️⃣ Atualizando Service para 'canceled'...\n";
$service->update(['status' => 'canceled']);
echo "   Service Status: " . $service->status . "\n";

// Recarregar logo
$logo->refresh();
$service->load('logoDetails');
echo "   Logo Status (after update): " . $logo->status . "\n";
if ($service->logoDetails) {
    echo "   LogoDetails Status: " . $service->logoDetails->status . "\n";
}
echo "\n";

// Log check
echo "4️⃣ Verificando logs...\n";
$logs = \DB::table('activity_logs')
    ->where('subject_type', 'App\\Models\\Service')
    ->where('subject_id', $service->id)
    ->orderBy('created_at', 'desc')
    ->limit(5)
    ->get();
echo "   Activity logs para esta service: " . count($logs) . "\n";

// Limpar
$service->delete();
?>
