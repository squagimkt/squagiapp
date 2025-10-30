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
        // novos campos
        'due_date_reminder',
        'reminder_days',
        'parent_expense_id',
        'is_parcel',
        'parcel_number',
        'total_parcels',
    ];

    protected $casts = [
        'payment_limit_date' => 'date',
        'value' => 'decimal:2',
        'infinite_recurrence' => 'boolean',
        'billable' => 'boolean',
        'due_date_reminder' => 'boolean',
        'is_parcel' => 'boolean',
        'reminder_days' => 'integer',
        'total_parcels' => 'integer',
    ];

    /**
     * Boot method to add model events
     */
    protected static function boot()
    {
        parent::boot();

        // Validação: apenas user_id OU company_id pode ser preenchido
        static::saving(function ($expense) {
            // Apenas impedir que ambos sejam preenchidos ao mesmo tempo
            if ($expense->user_id && $expense->company_id) {
                throw new \Exception('Uma despesa não pode ter user_id e company_id ao mesmo tempo.');
            }
        });

        // Quando deletar uma despesa mestre, deletar todas as filhas
        static::deleting(function ($expense) {
            // Se for uma despesa mestre (tem filhas), deletar todas as filhas
            if ($expense->children()->exists()) {
                $expense->children()->each(function ($child) {
                    $child->delete();
                });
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
     * Relacionamento com a despesa pai (parcelas/recorrência)
     */
    public function parentExpense(): BelongsTo
    {
        return $this->belongsTo(Expense::class, 'parent_expense_id');
    }

    /**
     * Relacionamento com despesas filhas
     */
    public function children(): HasMany
    {
        return $this->hasMany(Expense::class, 'parent_expense_id');
    }

    /**
     * Calcula o total pago
     */
    public function getTotalPaidAttribute(): float
    {
        // Usa a relação carregada se disponível, senão faz query
        if ($this->relationLoaded('payments')) {
            return (float) $this->payments->sum('value');
        }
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
