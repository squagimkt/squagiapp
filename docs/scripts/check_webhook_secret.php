<?php
define('LARAVEL_START', microtime(true));
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\PaymentMethodsConfig;

$config = PaymentMethodsConfig::where('provider', 'mercadopago')->first();

if ($config) {
    echo "Webhook config no banco:\n";
    var_dump($config->webhook_config);
    
    echo "\nWebhook Secret (exato):\n";
    echo $config->webhook_config['webhook_secret'];
    echo "\n\nLength: " . strlen($config->webhook_config['webhook_secret']) . "\n";
    echo "Expected length: 64\n";
} else {
    echo "❌ Configuração não encontrada!\n";
}
