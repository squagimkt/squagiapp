<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Verificar se os status foram adicionados corretamente
echo "📋 Testando novos status em service_logos:\n\n";

// Tentar atualizar com waiting_payment
$logo = \App\Models\ServiceLogo::first();
if ($logo) {
    echo "📝 Status atual: " . $logo->status . "\n";
    
    try {
        $logo->update(['status' => 'waiting_payment']);
        echo "✅ Status 'waiting_payment' atualizado com sucesso!\n";
    } catch (\Exception $e) {
        echo "❌ Erro ao atualizar para waiting_payment: " . $e->getMessage() . "\n";
    }
    
    // Tentar atualizar com canceled
    try {
        $logo->update(['status' => 'canceled']);
        echo "✅ Status 'canceled' atualizado com sucesso!\n";
    } catch (\Exception $e) {
        echo "❌ Erro ao atualizar para canceled: " . $e->getMessage() . "\n";
    }
    
    // Voltar para pending
    $logo->update(['status' => 'pending']);
    echo "✅ Voltado para 'pending'\n";
} else {
    echo "❌ Nenhum ServiceLogo encontrado\n";
}

echo "\n📊 Verificando estrutura do banco:\n";
$result = \DB::select("SHOW FULL COLUMNS FROM service_logos WHERE Field = 'status'");
if ($result) {
    echo json_encode($result[0], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
}
?>
