<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\StatusEnum;
use App\Traits\HasActivityLogging;

class ExpensePayment extends Model
{
    use HasFactory, HasActivityLogging;

    protected $fillable = [
        'expense_id',
        'transaction_id',
        'date',
        'value',
        'file',
        'comment',
        // novos campos
        'payment_method',
        'approved_by_user_id',
        'approved_at',
    ];

    protected $casts = [
        'date' => 'date',
        'value' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    /**
     * Boot method to add model events
     */
    protected static function boot()
    {
        parent::boot();

        // Atualiza o status da despesa após salvar pagamento
        static::saved(function ($payment) {
            $payment->updateExpenseStatus();
        });

        // Atualiza o status da despesa após deletar pagamento
        static::deleted(function ($payment) {
            $payment->updateExpenseStatus();
        });
    }

    /**
     * Relacionamento com a despesa
     */
    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    /**
     * Usuário que aprovou o pagamento
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'approved_by_user_id');
    }

    /**
     * Atualiza o status da despesa baseado nos pagamentos
     */
    protected function updateExpenseStatus(): void
    {
        $expense = $this->expense;
        
        if (!$expense) {
            return;
        }

        $totalPaid = $expense->payments()->sum('value');
        
        if ($totalPaid >= $expense->value) {
            $expense->status = StatusEnum::EXPENSE_PAID;
        } elseif ($totalPaid > 0) {
            $expense->status = StatusEnum::EXPENSE_PENDING; // Parcialmente pago, mas ainda pendente
        }
        
        $expense->saveQuietly(); // Evita loops infinitos
    }
}
