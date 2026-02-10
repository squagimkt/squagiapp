<?php

namespace App\Console\Commands;

use App\Models\PaymentMethodsConfig;
use Illuminate\Console\Command;

class SetupMercadopagoConfig extends Command
{
    protected $signature = 'mercadopago:setup {access_token?} {user_id?} {pos_id?}';
    protected $description = 'Setup Mercado Pago configuration';

    public function handle()
    {
        $accessToken = $this->argument('access_token') ?? $this->ask('Mercado Pago Access Token');
        $userId = $this->argument('user_id') ?? $this->ask('Mercado Pago User ID');
        $posId = $this->argument('pos_id') ?? $this->ask('Mercado Pago POS External ID');

        if (empty($accessToken) || empty($userId) || empty($posId)) {
            $this->error('All fields are required');
            return 1;
        }
 
        try {
            $config = PaymentMethodsConfig::updateOrCreate(
                ['provider' => 'mercadopago'],
                [
                    'api_key' => $accessToken,
                    'environment' => 'production',
                    'is_active' => true,
                    'webhook_config' => [
                        'user_id' => $userId,
                        'pos_id' => $posId,
                        'environment' => 'production',
                    ],
                ]
            );

            $this->info('✓ Mercado Pago configuration saved successfully!');
            $this->table(
                ['Field', 'Value'],
                [
                    ['Provider', 'mercadopago'],
                    ['User ID', $userId],
                    ['POS ID', $posId],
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
