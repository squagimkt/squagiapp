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

        $log = ActivityLog::create([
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

        // Capturar metadados contextuais
        $this->storeContextualMetadata($log, $model, 'create');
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

        // Capturar metadados contextuais
        $this->storeContextualMetadata($log, $model, 'update');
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

        $log = ActivityLog::create([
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

        // Capturar metadados contextuais
        $this->storeContextualMetadata($log, $model, 'delete');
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

        // Para create/update/delete de invoices
        if ($modelName === 'Invoice') {
            $metadata = [
                'invoice_value' => 'R$ ' . number_format($model->total, 2, ',', '.'),
                'invoice_duedate' => $model->duedate ? (new \DateTime($model->duedate))->format('d/m/Y') : 'Não informado',
                'invoice_status' => $model->status_label ?? $model->status ?? 'Desconhecido',
            ];

            // Se tem cliente (lead_id), puxar dados do cliente
            if ($model->lead_id) {
                try {
                    $lead = $model->lead;
                    if ($lead) {
                        $metadata['client_name'] = $lead->name;
                        $metadata['client_email'] = $lead->email;
                        $metadata['client_phone'] = $lead->whatsapp ?? 'Não informado';
                        $metadata['client_id'] = $lead->id;
                    }
                } catch (\Exception $e) {
                    // Silenciosamente ignorar erro ao puxar lead
                }
            }

            $this->storeMetadata($log, $metadata);
            return;
        }

        // Para create/update/delete de despesas
        if ($modelName === 'Expense') {
            $metadata = [
                'expense_value' => 'R$ ' . number_format($model->value, 2, ',', '.'),
                'expense_date' => $model->date ? (new \DateTime($model->date))->format('d/m/Y') : 'Não informado',
                'expense_category' => $model->category ?? 'Sem categoria',
                'expense_description' => substr($model->description ?? '', 0, 100),
                'expense_payment_status' => $model->payment_status ?? 'Pendente',
            ];

            $this->storeMetadata($log, $metadata);
            return;
        }

        // Para create/update/delete de leads
        if ($modelName === 'Lead') {
            $metadata = [
                'lead_name' => $model->name,
                'lead_email' => $model->email ?? 'Não informado',
                'lead_phone' => $model->whatsapp ?? 'Não informado',
                'lead_stage' => $model->stage ?? 'Sem estágio',
                'lead_source' => $model->source ?? 'Sem fonte',
            ];

            $this->storeMetadata($log, $metadata);
            return;
        }

        // Para create/update/delete de orçamentos
        if ($modelName === 'Estimate') {
            $metadata = [
                'estimate_value' => 'R$ ' . number_format($model->total ?? 0, 2, ',', '.'),
                'estimate_validity' => $model->validity_date ? (new \DateTime($model->validity_date))->format('d/m/Y') : 'Não informado',
                'estimate_status' => $model->status ?? 'Rascunho',
            ];

            // Se tem cliente
            if ($model->lead_id) {
                try {
                    $lead = $model->lead;
                    if ($lead) {
                        $metadata['client_name'] = $lead->name;
                        $metadata['client_email'] = $lead->email;
                        $metadata['client_phone'] = $lead->whatsapp ?? 'Não informado';
                        $metadata['client_id'] = $lead->id;
                    }
                } catch (\Exception $e) {
                    // Ignorar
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
