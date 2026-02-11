<?php
define('LARAVEL_START', microtime(true));
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\PaymentMethodsConfig;

$config = PaymentMethodsConfig::where('provider', 'mercadopago')->first();

if ($config) {
    echo "✅ Configuração Mercado Pago encontrada:\n\n";
    echo "Provider: " . $config->provider . "\n";
    echo "Is Active: " . ($config->is_active ? 'SIM' : 'NÃO') . "\n";
    echo "API Key: " . substr($config->api_key, 0, 30) . "...\n";
    echo "Secret Key: " . $config->secret_key . "\n";
    echo "\nWebhook Config:\n";
    echo json_encode($config->webhook_config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    
    // Extract user_id from token
    $tokenParts = explode('-', $config->api_key);
    $userIdFromToken = end($tokenParts);
    echo "\nUser ID extraído do token: " . $userIdFromToken . "\n";
    
    if ($config->webhook_config && isset($config->webhook_config['user_id'])) {
        echo "User ID no webhook_config: " . $config->webhook_config['user_id'] . "\n";
        echo "Match: " . ($config->webhook_config['user_id'] == $userIdFromToken ? '✅ SIM' : '❌ NÃO') . "\n";
    }
} else {
    echo "❌ Configuração não encontrada!\n";
}
