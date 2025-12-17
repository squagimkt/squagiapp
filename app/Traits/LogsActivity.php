<?php

namespace App\Traits;

use App\Models\ActivityLog;
use App\Models\ActivityLogChange;
use Illuminate\Database\Eloquent\Model;

trait LogsActivity
{
    /**
     * Log an activity action
     */
    public function logActivity(
        string $action,
        Model $model,
        ?Model $relatedModel = null,
        array $changes = [],
        string $category = 'default',
        ?string $description = null
    ): ActivityLog {
        $user = auth()->user();
        $company = $user?->company;

        $log = ActivityLog::create([
            'user_id' => $user?->id,
            'user_type' => $user ? 'user' : 'system',
            'company_id' => $company?->id,
            'action' => $action,
            'model_type' => class_basename($model),
            'model_id' => $model->id,
            'related_model_type' => $relatedModel ? class_basename($relatedModel) : null,
            'related_model_id' => $relatedModel?->id,
            'category' => $category,
            'description' => $description ?? $this->generateDescription($action, $model),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        // Log field changes
        if (!empty($changes)) {
            foreach ($changes as $field => $change) {
                ActivityLogChange::create([
                    'activity_log_id' => $log->id,
                    'field_name' => $field,
                    'old_value' => $change['old'] ?? null,
                    'new_value' => $change['new'] ?? null,
                ]);
            }
        }

        return $log;
    }

    /**
     * Log model creation
     */
    public function logModelCreated(Model $model, string $category = 'default', ?string $description = null): ActivityLog
    {
        $description = $description ?? "{$this->getModelLabel($model)} criado com sucesso.";
        return $this->logActivity('create', $model, category: $category, description: $description);
    }

    /**
     * Log model update with changes
     */
    public function logModelUpdated(Model $model, array $changes, string $category = 'default', ?string $description = null): ActivityLog
    {
        $description = $description ?? "{$this->getModelLabel($model)} atualizado.";
        return $this->logActivity('update', $model, changes: $changes, category: $category, description: $description);
    }

    /**
     * Log model deletion
     */
    public function logModelDeleted(Model $model, string $category = 'default', ?string $description = null): ActivityLog
    {
        $description = $description ?? "{$this->getModelLabel($model)} deletado.";
        return $this->logActivity('delete', $model, category: $category, description: $description);
    }

    /**
     * Get human-friendly model label
     */
    protected function getModelLabel(Model $model): string
    {
        $modelName = class_basename($model);
        
        // Map model names to friendly labels
        $labels = [
            'User' => 'Usuário',
            'Invoice' => 'Fatura',
            'Expense' => 'Despesa',
            'Estimate' => 'Orçamento',
            'Lead' => 'Cliente Potencial',
            'Collaborator' => 'Colaborador',
            'Item' => 'Item',
            'LeadSource' => 'Fonte de Lead',
            'LeadStage' => 'Estágio de Lead',
            'Coupon' => 'Cupom',
            'ExpenseCategory' => 'Categoria de Despesa',
            'TaxRate' => 'Taxa',
            'Company' => 'Empresa',
        ];

        return $labels[$modelName] ?? $modelName;
    }

    /**
     * Generate a description based on action and model
     */
    protected function generateDescription(string $action, Model $model): string
    {
        $label = $this->getModelLabel($model);
        
        return match($action) {
            'create' => "{$label} criado com sucesso.",
            'update' => "{$label} atualizado.",
            'delete' => "{$label} deletado.",
            'restore' => "{$label} restaurado.",
            'approve' => "{$label} aprovado.",
            'reject' => "{$label} rejeitado.",
            'download' => "{$label} baixado.",
            'export' => "{$label} exportado.",
            'import' => "{$label} importado.",
            default => "Ação '{$action}' realizada em {$label}.",
        };
    }

    /**
     * Track changes between old and new values
     */
    protected function trackChanges(array $old, array $new, array $ignoreFields = []): array
    {
        $changes = [];
        $defaultIgnore = ['created_at', 'updated_at', 'deleted_at', 'remember_token', 'password'];
        $ignore = array_merge($defaultIgnore, $ignoreFields);

        foreach ($new as $field => $value) {
            if (in_array($field, $ignore)) {
                continue;
            }

            $oldValue = $old[$field] ?? null;
            if ($oldValue !== $value) {
                $changes[$field] = [
                    'old' => $oldValue,
                    'new' => $value,
                ];
            }
        }

        return $changes;
    }
}
