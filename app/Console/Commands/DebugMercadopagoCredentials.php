<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PaymentMethodsConfig;

class DebugMercadopagoCredentials extends Command
{
    protected $signature = 'mercadopago:debug-creds';
    protected $description = 'Debug which Mercado Pago credentials are being used';

    public function handle()
    {
        $config = PaymentMethodsConfig::where('provider', 'mercadopago')
            ->where('is_active', true)
            ->first();

        if (!$config) {
            $this->error('No active Mercado Pago config found');
            return;
        }

        $currentEnv = $config->current_environment ?? 'production';
        $this->info("Current Environment: {$currentEnv}");

        $this->table(['Field', 'Value'], [
            ['Is Active', $config->is_active ? 'YES' : 'NO'],
            ['Current Environment', $currentEnv],
            ['Production API Key (first 50 chars)', substr($config->api_key ?? 'NULL', 0, 50)],
            ['Production API Key Exists', !empty($config->api_key) ? 'YES' : 'NO'],
            ['Test API Key (first 50 chars)', substr($config->test_api_key ?? 'NULL', 0, 50)],
            ['Test API Key Exists', !empty($config->test_api_key) ? 'YES' : 'NO'],
        ]);

        // Show which key will be used
        $this->newLine();
        if ($currentEnv === 'sandbox' && !empty($config->test_api_key)) {
            $keyUsed = $config->test_api_key;
            $keyType = 'TEST';
            $this->info("✓ Will use TEST credentials (Token Type: {$keyType})");
        } else {
            $keyUsed = $config->api_key;
            $keyType = 'PRODUCTION';
            $this->info("✓ Will use PRODUCTION credentials (Token Type: {$keyType})");
        }

        // Show full key for inspection
        $this->newLine();
        $this->line("<fg=yellow>Full Key Being Used ($keyType):</>");
        $this->line("<fg=cyan>{$keyUsed}</>");
        
        // Test the key by checking with Mercado Pago
        $this->newLine();
        $this->info('Testing credentials with Mercado Pago API...');
        
        $response = \Illuminate\Support\Facades\Http::withHeaders([
            'Authorization' => "Bearer {$keyUsed}",
        ])->timeout(5)->withoutVerifying()->get('https://api.mercadopago.com/v1/users/me');

        if ($response->successful()) {
            $data = $response->json();
            $this->info("✓ Credentials are VALID");
            $this->line("User ID: " . ($data['id'] ?? 'N/A'));
            $this->line("Account Type: " . ($data['type'] ?? 'N/A'));
        } else {
            $this->error("✗ Credentials are INVALID");
            $this->error("Status: " . $response->status());
            $error = $response->json();
            $this->error("Error: " . ($error['message'] ?? json_encode($error)));
            
            // Check if token appears to be for live instead of test
            if ($response->status() === 401 && strpos($response->body(), 'Unauthorized use of live credentials') !== false) {
                $this->newLine();
                $this->warn("⚠ The TEST credentials you saved appear to be PRODUCTION credentials!");
                $this->warn("You must get SEPARATE test credentials from your Mercado Pago account.");
            }
        }
    }
}
