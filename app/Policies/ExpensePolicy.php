<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

class ExpensePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'colab']);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Expense $expense): bool
    {
        return in_array($user->role, ['admin', 'colab']);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'colab']);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Expense $expense): bool
    {
        return in_array($user->role, ['admin', 'colab']);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Expense $expense): bool
    {
        // Apenas admin e colab podem deletar
        if (!in_array($user->role, ['admin', 'colab'])) {
            return false;
        }

        // Despesas pagas não podem ser deletadas
        if ($expense->status === 'pago') {
            return false;
        }

        // Parcelas (de parcelamento) não podem ser deletadas, apenas canceladas
        if ($expense->is_parcel || $expense->parent_expense_id) {
            return false;
        }

        return true;
    }
}
