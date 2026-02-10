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

        $this->info("Current Configuration - Production Only");

        $this->table(['Field', 'Value'], [
            ['Is Active', $config->is_active ? 'YES' : 'NO'],
            ['API Key (first 50 chars)', substr($config->api_key ?? 'NULL', 0, 50)],
            ['API Key Exists', !empty($config->api_key) ? 'YES' : 'NO'],
        ]);

        // Show full key for inspection
        $this->newLine();
        $this->info('Production API Token:');
        $this->line("<fg=cyan>{$config->api_key}</>");
        
        // Test the key by checking with Mercado Pago
        $this->newLine();
        $this->info('Testing credentials with Mercado Pago API...');
        
        $response = \Illuminate\Support\Facades\Http::withHeaders([
            'Authorization' => "Bearer {$config->api_key}",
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
