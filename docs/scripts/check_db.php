<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Check Mercado Pago config
$config = App\Models\PaymentMethodsConfig::where('provider', 'mercadopago')->first();
if ($config) {
    $apiKey = $config->api_key;
    echo "=== DIAGNÓSTICO DA CHAVE ===\n";
    echo "API Key Length: " . strlen($apiKey) . "\n";
    echo "First 50 chars: " . substr($apiKey, 0, 50) . "\n";
    echo "Last 50 chars: " . substr($apiKey, -50) . "\n\n";
    
    // Testar com /v1/payments/search que é mais simples
    echo "=== TESTE COM PAYMENTS SEARCH ===\n";
    
    $response = \Illuminate\Support\Facades\Http::withHeaders([
        'Authorization' => 'Bearer ' . $apiKey,
        'Content-Type' => 'application/json',
        'Accept' => 'application/json',
    ])->withOptions(['verify' => false])->get('https://api.mercadopago.com/v1/payments/search', [
        'limit' => 1
    ]);
    
    echo "Status: " . $response->status() . "\n";
    
    if ($response->status() === 200) {
        echo "✓ Credencial VÁLIDA!\n";
        $data = $response->json();
        echo "  Total de pagamentos: " . ($data['total'] ?? 'N/A') . "\n";
    } elseif ($response->status() === 401) {
        echo "❌ Credencial INVÁLIDA (Unauthorized)\n";
        $error = $response->json();
        echo "  Mensagem: " . ($error['message'] ?? 'Desconhecido') . "\n";
    } else {
        echo "⚠️ Status: " . $response->status() . "\n";
        var_dump($response->json());
    }
} else {
    echo "❌ Nenhuma configuração!\n";
}

