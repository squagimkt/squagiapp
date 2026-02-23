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
        return in_array($user->role, ['admin', ...User::COLLABORATOR_ROLES]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Expense $expense): bool
    {
        return in_array($user->role, ['admin', ...User::COLLABORATOR_ROLES]);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', ...User::COLLABORATOR_ROLES]);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Expense $expense): bool
    {
        return in_array($user->role, ['admin', ...User::COLLABORATOR_ROLES]);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Expense $expense): bool
    {
        // Regra de autorização: apenas papel (admin ou colaborador)
        // Regras de negócio (pago/parcelas) são tratadas no controller para mensagens amigáveis
        return in_array($user->role, ['admin', ...User::COLLABORATOR_ROLES]);
    }
}
