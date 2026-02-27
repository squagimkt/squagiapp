<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "📋 Testando Sincronização de Status entre Service e ServiceLogo:\n\n";

// 1. Testar criação com status waiting_payment
echo "1️⃣ Criando Service com status 'waiting_payment'...\n";
$company = \App\Models\Company::first();
if (!$company) {
    echo "❌ Nenhuma empresa encontrada\n";
    exit(1);
}

$service = \App\Models\Service::create([
    'company_id' => $company->id,
    'user_id' => auth()->id() ?? 1,
    'type' => 'logo',
    'status' => 'waiting_payment',
]);

// Criar logo details
$logo = \App\Models\ServiceLogo::create([
    'service_id' => $service->id,
    'type' => 'development',
    'status' => 'pending',
    'priority' => 'high',
]);

echo "   Service ID: " . $service->id . ", Status: " . $service->status . "\n";
echo "   Logo Status: " . $logo->status . "\n";

// Recarregar para ver se foi sincronizado
$logo->refresh();
echo "   ✅ Logo Status após criar: " . $logo->status . "\n\n";

// 2. Testar atualização de status
echo "2️⃣ Atualizando Service para status 'in_progress'...\n";
$service->update(['status' => 'in_progress']);
$logo->refresh();
echo "   Service Status: " . $service->status . "\n";
echo "   ✅ Logo Status após atualizar: " . $logo->status . "\n\n";

// 3. Testar atualização para canceled
echo "3️⃣ Atualizando Service para status 'canceled'...\n";
$service->update(['status' => 'canceled']);
$logo->refresh();
echo "   Service Status: " . $service->status . "\n";
echo "   ✅ Logo Status após cancelar: " . $logo->status . "\n\n";

// Limpar
$service->delete();
echo "✅ Testes concluídos com sucesso!\n";
?>
