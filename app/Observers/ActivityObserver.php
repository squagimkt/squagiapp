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

        $logData = [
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
        ];

        // Add lead_id if the model has it
        if ($model->lead_id ?? false) {
            $logData['lead_id'] = $model->lead_id;
        }

        $log = ActivityLog::create($logData);

        // Store contextual metadata
        $this->storeContextualMetadata($log, $model, 'create');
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

        // If no relevant changes, skip logging completely
        if (empty($changes)) {
            return;
        }

        $logData = [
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
        ];

        // Add lead_id if the model has it
        if ($model->lead_id ?? false) {
            $logData['lead_id'] = $model->lead_id;
        }

        $log = ActivityLog::create($logData);

        // Log individual field changes
        foreach ($changes as $field => $newValue) {
            if ($this->isIgnoredField($field)) {
                continue;
            }

            $oldValue = $model->getOriginal($field);
            
            // Converter arrays/objects para JSON string para log
            if (is_array($oldValue) || is_object($oldValue)) {
                $oldValue = json_encode($oldValue, JSON_UNESCAPED_UNICODE);
            }
            if (is_array($newValue) || is_object($newValue)) {
                $newValue = json_encode($newValue, JSON_UNESCAPED_UNICODE);
            }

            ActivityLogChange::create([
                'activity_log_id' => $log->id,
                'field_name' => $field,
                'old_value' => $oldValue,
                'new_value' => $newValue,
            ]);
        }

        // Store contextual metadata
        $this->storeContextualMetadata($log, $model, 'update');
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

        $logData = [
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
        ];

        // Add lead_id if the model has it
        if ($model->lead_id ?? false) {
            $logData['lead_id'] = $model->lead_id;
        }

        $log = ActivityLog::create($logData);

        // Store contextual metadata
        $this->storeContextualMetadata($log, $model, 'delete');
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
            'Lead',  // LeadObserver handles Lead logging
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
            // Timestamp fields that represent actions, not content changes
            'accepted_at',
            'rejected_at',
            'approved_at',
            'webhook_sent_at',
            'email_verified_at',
            'last_triggered_at',
            'last_failed_at',
            'link_expires_at',
            'attempted_at',
            'idempotency_lock_at',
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
            'Invoice' => 'invoice',
            'Expense' => 'despesas',
            'Estimate' => 'estimate',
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

    /**
     * Store contextual metadata for specific models and actions
     */
    private function storeContextualMetadata(ActivityLog $log, Model $model, string $action): void
    {
        $modelName = class_basename($model);

        // Para create/delete/update de usuários
        if ($modelName === 'User') {
            $metadata = [
                'user_id' => $model->id,
                'user_name' => trim($model->first_name . ' ' . $model->last_name),
                'user_email' => $model->email,
                'user_phone' => $model->phone ?? 'Não informado',
            ];

            if ($action === 'delete') {
                $metadata['deleted_id'] = $metadata['user_id'];
                $metadata['deleted_name'] = $metadata['user_name'];
                $metadata['deleted_email'] = $metadata['user_email'];
                $metadata['deleted_phone'] = $metadata['user_phone'];
            } elseif ($action === 'create') {
                $metadata['created_user_id'] = $metadata['user_id'];
                $metadata['created_user_name'] = $metadata['user_name'];
                $metadata['created_email'] = $metadata['user_email'];
                $metadata['created_phone'] = $metadata['user_phone'];
            }

            $this->storeMetadata($log, $metadata);
            return;
        }

        // Para Invoices
        if ($modelName === 'Invoice') {
            $metadata = [
                'invoice_value' => $model->value ? 'R$ ' . number_format($model->value, 2, ',', '.') : 'Não informado',
                'invoice_duedate' => $model->duedate ? (new \DateTime($model->duedate))->format('d/m/Y') : 'Não informado',
                'invoice_status' => $model->status ?? 'Não informado',
            ];

            if ($model->company_id) {
                $metadata['invoice_company_id'] = $model->company_id;
                try {
                    $company = $model->company;
                    if ($company) {
                        $metadata['invoice_company_name'] = $company->name;
                    }
                } catch (\Exception $e) {
                    //
                }
            }

            if ($model->client_id) {
                $metadata['client_id'] = $model->client_id;
                try {
                    $client = $model->client;
                    if ($client) {
                        $metadata['client_name'] = $client->name;
                        $metadata['client_email'] = $client->email;
                        $metadata['client_phone'] = $client->whatsapp ?? 'Não informado';
                    }
                } catch (\Exception $e) {
                    //
                }
            }

            $this->storeMetadata($log, $metadata);
            return;
        }

        // Para Expenses
        if ($modelName === 'Expense') {
            $metadata = [
                'expense_value' => $model->value ? 'R$ ' . number_format($model->value, 2, ',', '.') : 'Não informado',
                'expense_date' => $model->date ? (new \DateTime($model->date))->format('d/m/Y') : 'Não informado',
                'expense_category' => $model->category ?? 'Não informado',
                'expense_description' => $model->description ?? 'Não informado',
                'expense_payment_status' => $model->payment_status ?? 'Não informado',
            ];

            $this->storeMetadata($log, $metadata);
            return;
        }

        // Para Leads
        if ($modelName === 'Lead') {
            $metadata = [
                'lead_name' => $model->name ?? 'Não informado',
                'lead_email' => $model->email ?? 'Não informado',
                'lead_phone' => $model->whatsapp ?? 'Não informado',
                'lead_stage' => $model->stage ?? 'Não informado',
                'lead_source' => $model->source ?? 'Não informado',
            ];

            $this->storeMetadata($log, $metadata);
            return;
        }

        // Para Estimates
        if ($modelName === 'Estimate') {
            $metadata = [
                'estimate_value' => $model->total_value ? 'R$ ' . number_format($model->total_value, 2, ',', '.') : 'Não informado',
                'estimate_validity' => $model->validity ?? 'Não informado',
                'estimate_status' => $model->status ?? 'Não informado',
            ];

            if ($model->client_id) {
                $metadata['client_id'] = $model->client_id;
                try {
                    $client = $model->client;
                    if ($client) {
                        $metadata['client_name'] = $client->name;
                        $metadata['client_email'] = $client->email;
                        $metadata['client_phone'] = $client->whatsapp ?? 'Não informado';
                    }
                } catch (\Exception $e) {
                    //
                }
            }

            $this->storeMetadata($log, $metadata);
            return;
        }
    }

    /**
     * Helper function to store metadata
     */
    private function storeMetadata(ActivityLog $log, array $metadata): void
    {
        foreach ($metadata as $key => $value) {
            $log->meta()->create([
                'key' => $key,
                'value' => $value,
            ]);
        }
    }
}
