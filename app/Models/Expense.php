<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\StatusEnum;
use App\Traits\HasActivityLogging;

class Expense extends Model
{
    use HasFactory, HasActivityLogging;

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
        'service_id',
        'code',
        'file',
        // novos campos
        'due_date_reminder',
        'reminder_days',
        'parent_expense_id',
        'is_parcel',
        'parcel_number',
        'total_parcels',
        'discount_amount',
        'fine_amount',
        'tax_amount',
        // idempotência
        'idempotency_key',
        'idempotency_lock_at',
    ];

    protected $casts = [
        'payment_limit_date' => 'date',
        'value' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'fine_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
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

        // Quando deletar uma despesa mestre, deletar todas as filhas
        static::deleting(function ($expense) {
            // Se for uma despesa mestre (tem filhas), deletar todas as filhas
            if ($expense->children()->exists()) {
                $expense->children()->each(function ($child) {
                    $child->delete();
                });
            }

            // Só desvincula/deleta ganhos se a despesa NÃO estiver paga
            if ($expense->status !== StatusEnum::EXPENSE_PAID && $expense->colabPayments()->exists()) {
                $expense->colabPayments()->each(function ($colabPayment) {
                    // Ao deletar o ColabPayment, registros em expense_colab_payments serão
                    // removidos em cascata (FK onDelete('cascade')).
                    $colabPayment->delete();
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
     * Relacionamento com serviço
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Relacionamento com pagamentos
     */
    public function payments(): HasMany
    {
        return $this->hasMany(ExpensePayment::class);
    }

    /**
     * Relacionamento com ganhos de colaborador vinculados (colab_payments)
     */
    public function colabPayments(): HasMany
    {
        return $this->hasMany(ColabPayment::class, 'expense_id');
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
     * Calcula o total final da despesa (valor + impostos - desconto + multa)
     */
    public function getTotalFinalAttribute(): float
    {
        $value = (float) $this->value;
        $taxAmount = (float) ($this->tax_amount ?? 0);
        $discountAmount = (float) ($this->discount_amount ?? 0);
        $fineAmount = (float) ($this->fine_amount ?? 0);
        
        return $value + $taxAmount - $discountAmount + $fineAmount;
    }

    /**
     * Calcula o valor pendente
     */
    public function getPendingValueAttribute(): float
    {
        return (float) ($this->getTotalFinalAttribute() - $this->getTotalPaidAttribute());
    }

    /**
     * Verifica se está totalmente pago
     */
    public function getIsFullyPaidAttribute(): bool
    {
        return $this->getTotalPaidAttribute() >= $this->getTotalFinalAttribute();
    }

    /**
     * Verifica se está atrasado
     */
    public function getIsOverdueAttribute(): bool
    {
        if (!$this->payment_limit_date) {
            return false;
        }
        
        return $this->status === StatusEnum::EXPENSE_PENDING && 
               $this->payment_limit_date < now()->startOfDay();
    }

    /**
     * Scope para despesas pendentes
     */
    public function scopePending($query)
    {
        return $query->where('status', StatusEnum::EXPENSE_PENDING);
    }

    /**
     * Scope para despesas pagas
     */
    public function scopePaid($query)
    {
        return $query->where('status', StatusEnum::EXPENSE_PAID);
    }

    /**
     * Scope para despesas atrasadas
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', StatusEnum::EXPENSE_PENDING)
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
