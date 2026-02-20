<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasActivityLogging;

class CompanyKey extends Model
{
    use HasFactory, HasActivityLogging;

    protected $table = 'company_keys';

    protected $fillable = [
        'company_id',
        'name',
        'type',
        'description',
        'host',
        'port',
        'login',
        'password',
        'credentials',
        'is_active',
        'last_used_at',
        'created_by',
        'updated_by',
        'idempotency_key',
        'idempotency_lock_at',
    ];

    protected $casts = [
        'password' => 'encrypted',
        'credentials' => 'encrypted:array',
        'is_active' => 'boolean',
        'last_used_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'idempotency_lock_at' => 'datetime',
    ];

    protected $hidden = ['password', 'credentials'];

    /**
     * Get the company that owns this key
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the user who created this key
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated this key
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Validação de campos obrigatórios por tipo
     */
    public static function getRequiredFieldsByType(string $type): array
    {
        return match ($type) {
            'simple' => ['host', 'login', 'password'],
            'ftps' => ['host', 'port', 'login', 'password'],
            'ssh' => ['host', 'port', 'login', 'password'],
            'smtp' => ['host', 'port', 'login', 'password'],
            'api' => ['host', 'credentials'],
            'database' => ['host', 'port', 'login', 'password'],
            'custom' => [],
            default => [],
        };
    }

    /**
     * Get validation rules for a specific type
     */
    public static function getValidationRulesByType(?string $type = null): array
    {
        $baseRules = [
            'type' => 'required|in:simple,ftps,ssh,smtp,api,database',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ];

        // If no type provided yet, return just base rules
        if ($type === null) {
            return $baseRules;
        }

        $rules = match ($type) {
            'simple' => [
                'host' => 'required|string|url',
                'login' => 'required|string|max:255',
                'password' => 'required|string',
            ],
            'ftps' => [
                'host' => 'required|string|max:255',
                'port' => 'required|integer|min:1|max:65535',
                'login' => 'required|string|max:255',
                'password' => 'required|string',
            ],
            'ssh' => [
                'host' => 'required|string|max:255',
                'port' => 'required|integer|min:1|max:65535',
                'login' => 'required|string|max:255',
                'password' => 'required|string',
            ],
            'smtp' => [
                'host' => 'required|string|max:255',
                'port' => 'required|integer|min:1|max:65535',
                'login' => 'required|string|max:255',
                'password' => 'required|string',
            ],
            'api' => [
                'host' => 'required|string|url',
                'credentials' => 'required|array',
                'credentials.api_key' => 'required|string',
                'credentials.api_secret' => 'required|string',
            ],
            'database' => [
                'host' => 'required|string|max:255',
                'port' => 'required|integer|min:1|max:65535',
                'login' => 'required|string|max:255',
                'password' => 'required|string',
            ],

            default => [],
        };

        return array_merge($baseRules, $rules);
    }

    /**
     * Get validation rules for UPDATE operations (password/credentials are optional)
     */
    public static function getUpdateValidationRulesByType(?string $type = null): array
    {
        $baseRules = [
            'type' => 'required|in:simple,ftps,ssh,smtp,api,database',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ];

        if ($type === null) {
            return $baseRules;
        }

        $rules = match ($type) {
            'simple' => [
                'host' => 'required|string|url',
                'login' => 'required|string|max:255',
                'password' => 'nullable|string', // Opcional na edição
            ],
            'ftps' => [
                'host' => 'required|string|max:255',
                'port' => 'required|integer|min:1|max:65535',
                'login' => 'required|string|max:255',
                'password' => 'nullable|string', // Opcional na edição
            ],
            'ssh' => [
                'host' => 'required|string|max:255',
                'port' => 'required|integer|min:1|max:65535',
                'login' => 'required|string|max:255',
                'password' => 'nullable|string', // Opcional na edição
            ],
            'smtp' => [
                'host' => 'required|string|max:255',
                'port' => 'required|integer|min:1|max:65535',
                'login' => 'required|string|max:255',
                'password' => 'nullable|string', // Opcional na edição
            ],
            'api' => [
                'host' => 'required|string|url',
                'credentials' => 'nullable|array', // Opcional na edição
                'credentials.api_key' => 'nullable|string', // Opcional na edição
                'credentials.api_secret' => 'nullable|string', // Opcional na edição
            ],
            'database' => [
                'host' => 'required|string|max:255',
                'port' => 'required|integer|min:1|max:65535',
                'login' => 'required|string|max:255',
                'password' => 'nullable|string', // Opcional na edição
            ],

            default => [],
        };

        return array_merge($baseRules, $rules);
    }

    /**
     * Mark this key as used
     */
    public function markAsUsed(): void
    {
        $this->update(['last_used_at' => now()]);
    }

    /**
     * Scope: Only active keys
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: Only for a specific company
     */
    public function scopeForCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Scope: Only specific type
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }
}
