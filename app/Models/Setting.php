<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'type'];

    /**
     * Get a setting value by key
     */
    public static function get(string $key, $default = null)
    {
        $setting = self::where('key', $key)->first();
        
        if (!$setting) {
            return $default;
        }

        return self::castValue($setting->value, $setting->type);
    }

    /**
     * Set a setting value by key
     */
    public static function set(string $key, $value, string $type = 'string')
    {
        $castValue = match($type) {
            'boolean' => $value ? '1' : '0',
            'integer' => (string)(int)$value,
            'json' => json_encode($value),
            default => (string)$value,
        };

        return self::updateOrCreate(
            ['key' => $key],
            [
                'value' => $castValue,
                'type' => $type,
            ]
        );
    }

    /**
     * Cast value based on type
     */
    private static function castValue($value, string $type)
    {
        return match($type) {
            'boolean' => $value === '1' || $value === true,
            'integer' => (int)$value,
            'json' => json_decode($value, true),
            default => $value,
        };
    }

    /**
     * Get default payment method
     */
    public static function getDefaultPaymentMethod(): string
    {
        return self::get('default_payment_method', 'mercadopago');
    }

    /**
     * Set default payment method
     */
    public static function setDefaultPaymentMethod(string $provider): void
    {
        self::set('default_payment_method', $provider);
    }
}
