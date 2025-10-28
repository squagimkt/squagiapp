<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'comment',
        'status',
        'payment_limit_date',
        'category_id',
        'value',
        'infinite_recurrence',
        'recurrence_period',
        'billable',
        'user_id',
        'company_id',
        'code',
        'file',
    ];

    protected $casts = [
        'payment_limit_date' => 'date',
        'value' => 'decimal:2',
        'infinite_recurrence' => 'boolean',
        'billable' => 'boolean',
    ];

    /**
     * Boot method to add model events
     */
    protected static function boot()
    {
        parent::boot();

        // Validação: apenas user_id OU company_id pode ser preenchido
        static::saving(function ($expense) {
            if ($expense->user_id && $expense->company_id) {
                throw new \Exception('Uma despesa não pode ter user_id e company_id ao mesmo tempo.');
            }
            if (!$expense->user_id && !$expense->company_id) {
                throw new \Exception('Uma despesa deve ter user_id OU company_id.');
            }
        });
    }

    /**
     * Relacionamento com categoria
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    /**
     * Relacionamento com usuário (quando billable)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relacionamento com empresa
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Relacionamento com pagamentos
     */
    public function payments(): HasMany
    {
        return $this->hasMany(ExpensePayment::class);
    }

    /**
     * Calcula o valor total pago
     */
    public function getTotalPaidAttribute(): float
    {
        return (float) $this->payments()->sum('value');
    }

    /**
     * Calcula o valor pendente
     */
    public function getPendingValueAttribute(): float
    {
        return (float) ($this->value - $this->getTotalPaidAttribute());
    }

    /**
     * Verifica se está totalmente pago
     */
    public function getIsFullyPaidAttribute(): bool
    {
        return $this->getTotalPaidAttribute() >= $this->value;
    }

    /**
     * Verifica se está atrasado
     */
    public function getIsOverdueAttribute(): bool
    {
        if (!$this->payment_limit_date) {
            return false;
        }
        
        return $this->status === 'pendente' && 
               $this->payment_limit_date < now()->startOfDay();
    }

    /**
     * Scope para despesas pendentes
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pendente');
    }

    /**
     * Scope para despesas pagas
     */
    public function scopePaid($query)
    {
        return $query->where('status', 'pago');
    }

    /**
     * Scope para despesas atrasadas
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', 'pendente')
                    ->whereNotNull('payment_limit_date')
                    ->where('payment_limit_date', '<', now()->startOfDay());
    }

    /**
     * Scope para despesas do mês atual
     */
    public function scopeCurrentMonth($query)
    {
        return $query->whereYear('payment_limit_date', now()->year)
                    ->whereMonth('payment_limit_date', now()->month);
    }

    /**
     * Scope para despesas recorrentes
     */
    public function scopeRecurring($query)
    {
        return $query->where('infinite_recurrence', true)
                    ->orWhereNotNull('recurrence_period');
    }

    /**
     * Scope para despesas faturáveis
     */
    public function scopeBillable($query)
    {
        return $query->where('billable', true);
    }
}
