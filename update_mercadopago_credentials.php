<?php
define('LARAVEL_START', microtime(true));
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\PaymentMethodsConfig;

$config = PaymentMethodsConfig::where('provider', 'mercadopago')->first();

if ($config) {
    // Atualizar com os valores corretos
    $config->api_key = 'APP_USR-8427660165423661-021100-2a9869f7185a58804dd507cfc0b98903-592237172';
    $config->secret_key = 'APP_USR-e907f8b4-c251-4d12-ab8c-6a930faf64a2';
    
    $config->webhook_config = [
        'user_id' => '592237172',
        'pos_id' => null,
        'webhook_secret' => 'e98353856c4c253d1cceddfdc6856e7cc24a31d6663ba559edb0267d62554edd'
    ];
    
    $config->save();
    
    echo "✅ Credenciais Mercado Pago corrigidas:\n\n";
    echo "API Key (Access Token): " . substr($config->api_key, 0, 40) . "...\n";
    echo "Secret Key (Public Key): " . $config->secret_key . "\n";
    echo "\nWebhook Config:\n";
    echo json_encode($config->webhook_config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
} else {
    echo "❌ Configuração não encontrada!\n";
}
