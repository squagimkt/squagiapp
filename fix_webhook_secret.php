<?php
define('LARAVEL_START', microtime(true));
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\PaymentMethodsConfig;

$config = PaymentMethodsConfig::where('provider', 'mercadopago')->first();

if ($config) {
    // O webhook_secret deve ser igual ao secret_key
    $config->webhook_config = [
        'user_id' => '592237172',
        'pos_id' => null,
        'webhook_secret' => $config->secret_key // Igual ao secret_key!
    ];
    
    $config->save();
    
    echo "✅ Webhook config corrigido:\n";
    echo json_encode($config->webhook_config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
} else {
    echo "❌ Configuração não encontrada!\n";
}
