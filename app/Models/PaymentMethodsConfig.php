<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class PaymentMethodsConfig extends Model
{
    protected $table = 'payment_methods_config';

    protected $fillable = [
        'provider',
        'api_key',
        'secret_key',
        'test_api_key',
        'test_secret_key',
        'environment',
        'current_environment',
        'is_active',
        'webhook_config',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'webhook_config' => 'array',
    ];

    protected $hidden = ['api_key', 'secret_key', 'test_api_key', 'test_secret_key'];

    /**
     * Obter a configuração por provider
     */
    public static function getByProvider(string $provider): ?self
    {
        return self::where('provider', $provider)->first();
    }

    /**
     * Verificar se um provider está configurado e ativo
     */
    public static function isProviderActive(string $provider): bool
    {
        $config = self::getByProvider($provider);
        return $config && $config->is_active && $config->api_key;
    }
}
