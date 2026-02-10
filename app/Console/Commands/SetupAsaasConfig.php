<?php

namespace App\Console\Commands;

use App\Models\PaymentMethodsConfig;
use Illuminate\Console\Command;

class SetupAsaasConfig extends Command
{
    protected $signature = 'asaas:setup {api_key?}';
    protected $description = 'Setup ASAAS configuration';

    public function handle()
    {
        $apiKey = $this->argument('api_key') ?? $this->ask('ASAAS API Key');

        if (empty($apiKey)) {
            $this->error('API Key is required');
            return 1;
        }

        try {
            $config = PaymentMethodsConfig::updateOrCreate(
                ['provider' => 'asaas'],
                [
                    'api_key' => $apiKey,
                    'environment' => 'production',
                    'is_active' => true,
                ]
            );

            $this->info('✓ ASAAS configuration saved successfully!');
            $this->table(
                ['Field', 'Value'],
                [
                    ['Provider', 'asaas'],
                    ['Active', 'Yes'],
                    ['Environment', 'production'],
                ]
            );

            return 0;
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            return 1;
        }
    }
}
