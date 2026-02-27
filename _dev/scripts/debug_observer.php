<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🔍 Debugando ServiceObserver:\n\n";

// Verificar se Observer está registrado
echo "1️⃣ Verificando se Observer está registrado...\n";
$observers = \App\Models\Service::getObservers();
echo "   Observers: " . json_encode($observers, JSON_PRETTY_PRINT) . "\n\n";

// Testar criação com logging
echo "2️⃣ Criando Service e testando manual sync...\n";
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

echo "   Service criada: ID " . $service->id . ", Status: " . $service->status . "\n";
echo "   Logo criada: ID " . $logo->id . ", Status: " . $logo->status . "\n\n";

// Testar manualmente se a relação funciona
echo "3️⃣ Verificando relação logoDetails...\n";
$service->load('logoDetails');
echo "   Has logoDetails: " . ($service->logoDetails ? 'YES' : 'NO') . "\n";
if ($service->logoDetails) {
    echo "   LogoDetails ID: " . $service->logoDetails->id . "\n";
    echo "   LogoDetails Status: " . $service->logoDetails->status . "\n\n";
}

// Atualizar manualmente para teste
echo "4️⃣ Testando atualização manual...\n";
$service->logoDetails()->update(['status' => 'waiting_payment']);
$logo->refresh();
echo "   Logo Status após update manual: " . $logo->status . "\n\n";

// Atualizar Service e ver se dispara observer
echo "5️⃣ Testando atualização via Service update...\n";
$service->update(['status' => 'in_progress']);
$logo->refresh();
echo "   Logo Status após service update: " . $logo->status . "\n";

// Limpar
$service->delete();
?>
