<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';

use App\Models\PaymentMethodsConfig;

$config = PaymentMethodsConfig::where('provider', 'mercadopago')->first();

if ($config) {
    echo "Provider: " . $config->provider . PHP_EOL;
    echo "Is Active: " . ($config->is_active ? 'SIM' : 'NAO') . PHP_EOL;
    echo "API Key presente: " . (!empty($config->api_key) ? 'SIM' : 'NAO') . PHP_EOL;
    echo "API Key (primeiros 30 chars): " . substr($config->api_key, 0, 30) . "..." . PHP_EOL;
    echo "Created: " . $config->created_at . PHP_EOL;
    echo "Updated: " . $config->updated_at . PHP_EOL;
    echo "Webhook Config: " . json_encode($config->webhook_config, JSON_PRETTY_PRINT) . PHP_EOL;
} else {
    echo "ERRO: Nenhuma configuracao Mercado Pago encontrada no banco de dados!" . PHP_EOL;
    echo "Verifique se foi salva em payment_methods_config" . PHP_EOL;
}
