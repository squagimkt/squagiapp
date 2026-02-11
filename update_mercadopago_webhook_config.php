<?php
define('LARAVEL_START', microtime(true));
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\PaymentMethodsConfig;

// Update Mercado Pago webhook configuration
$config = PaymentMethodsConfig::where('provider', 'mercadopago')->first();

if ($config) {
    $config->webhook_config = [
        'user_id' => '592237172',
        'pos_id' => null,
        'webhook_secret' => $config->secret_key ?? 'APP_USR-e907f8b4-c251-4d12-ab8c-6a930faf64a2'
    ];
    $config->save();
    echo "✅ Webhook config updated:\n";
    echo json_encode($config->webhook_config, JSON_PRETTY_PRINT) . "\n";
} else {
    echo "❌ Mercado Pago configuration not found!\n";
}
