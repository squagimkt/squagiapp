<?php

namespace App\Listeners;

use App\Models\ActivityLog;
use App\Models\ActivityLogChange;
use Illuminate\Database\Eloquent\Model;

class LogModelActivity
{
    /**
     * Handle model created event
     */
    public function handleCreated(Model $model): void
    {
        // Evitar logs recursivos
        if ($this->shouldIgnoreModel($model)) {
            return;
        }

        $user = auth()->user();
        $company = $user?->company;

        ActivityLog::create([
            'user_id' => $user?->id,
            'user_type' => $user ? 'user' : 'system',
            'company_id' => $company?->id,
            'action' => 'create',
            'model_type' => class_basename($model),
            'model_id' => $model->id,
            'category' => $this->getCategoryForModel($model),
            'description' => $this->getDescription($model, 'create'),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Handle model updated event
     */
    public function handleUpdated(Model $model): void
    {
        // Evitar logs recursivos
        if ($this->shouldIgnoreModel($model)) {
            return;
        }

        $user = auth()->user();
        $company = $user?->company;

        // Buscar mudanças (comparar dirty com atributos originais)
        $changes = $model->getDirty();
        
        // Se não há mudanças relevantes, não logar
        if (empty($this->filterIgnoredFields($changes))) {
            return;
        }

        $log = ActivityLog::create([
            'user_id' => $user?->id,
            'user_type' => $user ? 'user' : 'system',
            'company_id' => $company?->id,
            'action' => 'update',
            'model_type' => class_basename($model),
            'model_id' => $model->id,
            'category' => $this->getCategoryForModel($model),
            'description' => $this->getDescription($model, 'update'),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        // Registrar mudanças de campos
        foreach ($changes as $field => $newValue) {
            if ($this->isIgnoredField($field)) {
                continue;
            }

            $oldValue = $model->getOriginal($field);

            ActivityLogChange::create([
                'activity_log_id' => $log->id,
                'field_name' => $field,
                'old_value' => $oldValue,
                'new_value' => $newValue,
            ]);
        }
    }

    /**
     * Handle model deleted event
     */
    public function handleDeleted(Model $model): void
    {
        // Evitar logs recursivos
        if ($this->shouldIgnoreModel($model)) {
            return;
        }

        $user = auth()->user();
        $company = $user?->company;

        ActivityLog::create([
            'user_id' => $user?->id,
            'user_type' => $user ? 'user' : 'system',
            'company_id' => $company?->id,
            'action' => 'delete',
            'model_type' => class_basename($model),
            'model_id' => $model->id,
            'category' => $this->getCategoryForModel($model),
            'description' => $this->getDescription($model, 'delete'),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Get category for a specific model
     */
    private function getCategoryForModel(Model $model): string
    {
        $modelName = class_basename($model);

        return match($modelName) {
            'User' => 'usuarios',
            'Invoice' => 'faturas',
            'Expense' => 'despesas',
            'Estimate' => 'orcamentos',
            'Lead' => 'clientes',
            'Item' => 'itens',
            'LeadSource' => 'fontes',
            'LeadStage' => 'estagios',
            'Coupon' => 'cupons',
            'ExpenseCategory' => 'categorias',
            'Company' => 'empresas',
            'InvoicePayment' => 'pagamentos',
            'ExpensePayment' => 'pagamentos',
            default => 'geral',
        };
    }

    /**
     * Generate description for activity
     */
    private function getDescription(Model $model, string $action): string
    {
        $modelName = class_basename($model);
        
        $labels = [
            'User' => 'Usuário',
            'Invoice' => 'Fatura',
            'Expense' => 'Despesa',
            'Estimate' => 'Orçamento',
            'Lead' => 'Cliente Potencial',
            'Item' => 'Item',
            'LeadSource' => 'Fonte de Lead',
            'LeadStage' => 'Estágio',
            'Coupon' => 'Cupom',
            'ExpenseCategory' => 'Categoria',
            'Company' => 'Empresa',
            'InvoicePayment' => 'Pagamento de Fatura',
            'ExpensePayment' => 'Pagamento de Despesa',
        ];

        $label = $labels[$modelName] ?? $modelName;

        return match($action) {
            'create' => "{$label} criado com sucesso.",
            'update' => "{$label} atualizado.",
            'delete' => "{$label} deletado.",
            default => "Ação '{$action}' realizada.",
        };
    }

    /**
     * Fields to ignore when logging changes
     */
    private function isIgnoredField(string $field): bool
    {
        $ignored = [
            'created_at',
            'updated_at',
            'deleted_at',
            'remember_token',
            'password', // Para segurança, não logar mudanças de senha
        ];

        return in_array($field, $ignored);
    }

    /**
     * Filter out ignored fields from changes array
     */
    private function filterIgnoredFields(array $changes): array
    {
        return array_filter($changes, fn($field) => !$this->isIgnoredField($field), ARRAY_KEY_FILTER_USE_KEY);
    }

    /**
     * Check if model should be ignored from logging
     */
    private function shouldIgnoreModel(Model $model): bool
    {
        // Ignorar models relacionados ao logging para evitar loops infinitos
        $ignored = [
            'ActivityLog',
            'ActivityLogChange',
            'ActivityLogMeta',
        ];

        $modelName = class_basename($model);
        return in_array($modelName, $ignored);
    }
}
