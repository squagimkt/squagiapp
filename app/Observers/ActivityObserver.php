<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\ActivityLogChange;
use Illuminate\Database\Eloquent\Model;

class ActivityObserver
{
    /**
     * Handle the model "created" event.
     */
    public function created(Model $model): void
    {
        // Skip logging for activity log models themselves
        if ($this->shouldSkip($model)) {
            return;
        }

        // Skip if model has no ID (unsaved model)
        if (!$model->id) {
            return;
        }

        $user = auth()->user();
        $company = $user?->company;

        ActivityLog::create([
            'user_id' => $user?->id,
            'user_type' => $user ? 'user' : 'system',
            'company_id' => $company?->id,
            'action' => 'created',
            'model_type' => class_basename($model),
            'model_id' => $model->id,
            'category' => $this->getCategoryForModel($model),
            'description' => $this->getDescription($model, 'created'),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }

    /**
     * Handle the model "updated" event.
     */
    public function updated(Model $model): void
    {
        // Skip logging for activity log models themselves
        if ($this->shouldSkip($model)) {
            return;
        }

        // Skip if model has no ID
        if (!$model->id) {
            return;
        }

        $user = auth()->user();
        $company = $user?->company;

        // Get only changed fields
        $changes = $model->getChanges();
        
        // Filter out ignored fields
        $changes = $this->filterIgnoredFields($changes);

        // If no relevant changes, skip logging
        if (empty($changes)) {
            return;
        }

        $log = ActivityLog::create([
            'user_id' => $user?->id,
            'user_type' => $user ? 'user' : 'system',
            'company_id' => $company?->id,
            'action' => 'updated',
            'model_type' => class_basename($model),
            'model_id' => $model->id,
            'category' => $this->getCategoryForModel($model),
            'description' => $this->getDescription($model, 'updated'),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);

        // Log individual field changes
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
     * Handle the model "deleted" event.
     */
    public function deleted(Model $model): void
    {
        // Skip logging for activity log models themselves
        if ($this->shouldSkip($model)) {
            return;
        }

        // Skip if model has no ID
        if (!$model->id) {
            return;
        }

        $user = auth()->user();
        $company = $user?->company;

        ActivityLog::create([
            'user_id' => $user?->id,
            'user_type' => $user ? 'user' : 'system',
            'company_id' => $company?->id,
            'action' => 'deleted',
            'model_type' => class_basename($model),
            'model_id' => $model->id,
            'category' => $this->getCategoryForModel($model),
            'description' => $this->getDescription($model, 'deleted'),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }

    /**
     * Check if model should be skipped from logging
     */
    private function shouldSkip(Model $model): bool
    {
        $skipped = [
            'ActivityLog',
            'ActivityLogChange',
            'ActivityLogMeta',
        ];

        return in_array(class_basename($model), $skipped);
    }

    /**
     * Check if field should be ignored
     */
    private function isIgnoredField(string $field): bool
    {
        $ignored = [
            'created_at',
            'updated_at',
            'deleted_at',
            'remember_token',
            'password',
        ];

        return in_array($field, $ignored);
    }

    /**
     * Filter out ignored fields
     */
    private function filterIgnoredFields(array $changes): array
    {
        $filtered = [];
        foreach ($changes as $field => $value) {
            if (!$this->isIgnoredField($field)) {
                $filtered[$field] = $value;
            }
        }
        return $filtered;
    }

    /**
     * Get category for model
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
     * Get description for activity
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
            'created' => "{$label} criado com sucesso.",
            'updated' => "{$label} atualizado.",
            'deleted' => "{$label} deletado.",
            default => "Ação '{$action}' realizada.",
        };
    }
}
