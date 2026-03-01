<?php

namespace App\Observers;

use App\Models\Service;
use App\Services\StorageManager;

class ServiceObserver
{
    /**
     * Handle the Service "created" event.
     * Sincroniza o status inicial com ServiceLogo se necessário
     * Cria diretórios de armazenamento
     */
    public function created(Service $service): void
    {
        // Não sincronizar na criação - deixar ServiceLogo ser criado com seu próprio status
        // A sincronização acontece no método updated() apenas
        
        // Auto-create service storage directories
        try {
            $storageManager = new StorageManager();
            $storageManager->ensureServiceDirectories($service->id);
            
            \Log::info('Service directories auto-created on service creation', [
                'service_id' => $service->id,
                'type' => $service->type,
            ]);
        } catch (\Exception $e) {
            \Log::error('Error auto-creating service directories', [
                'service_id' => $service->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Handle the Service "updated" event.
     * Sincroniza mudanças de status com ServiceLogo
     */
    public function updated(Service $service): void
    {
        // Checar se status foi alterado
        if (!$service->isDirty('status')) {
            return;
        }

        // Recarregar relação para garantir que temos acesso aos logoDetails
        $service->load('logoDetails');
        
        if (!$service->logoDetails) {
            return;
        }

        $newStatus = $service->status;
        
        // Mapear status: Service → ServiceLogo
        // Status de service podem ser:
        // - waiting_payment: Aguardando pagamento da fatura
        // - pending: Pendente (ainda não aceito)
        // - accepted: Aceito para trabalhar
        // - in_progress: Em andamento
        // - completed: Concluído
        // - canceled: Cancelado
        
        // Status de service_logo são:
        // - pending: Pendente
        // - waiting_payment: Aguardando pagamento
        // - in_progress: Em andamento
        // - awaiting_review: Aguardando avaliação
        // - rejected: Reprovado
        // - completed: Concluído
        // - canceled: Cancelado
        
        $statusMapping = [
            'waiting_payment' => 'waiting_payment',
            'pending' => 'pending',
            'accepted' => 'in_progress',
            'in_progress' => 'in_progress',
            'completed' => 'completed',
            'canceled' => 'canceled',
        ];
        
        $logoStatus = $statusMapping[$newStatus] ?? $newStatus;
        
        $service->logoDetails()->update(['status' => $logoStatus]);
        
        \Log::info('ServiceObserver: Status sincronizado com sucesso', [
            'service_id' => $service->id,
            'service_status' => $newStatus,
            'logo_status' => $logoStatus,
        ]);
    }

    /**
     * Handle the Service "deleted" event.
     */
    public function deleted(Service $service): void
    {
        //
    }

    /**
     * Handle the Service "deleting" event.
     * Clean up service storage directories when service is deleted
     */
    public function deleting(Service $service): void
    {
        try {
            $storageManager = new StorageManager();
            $storageManager->deleteServiceDirectory($service->id);
            
            \Log::info('Service directory auto-deleted on service deletion', [
                'service_id' => $service->id,
            ]);
        } catch (\Exception $e) {
            \Log::error('Error auto-deleting service directory', [
                'service_id' => $service->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Handle the Service "restored" event.
     */
    public function restored(Service $service): void
    {
        //
    }

    /**
     * Handle the Service "force deleted" event.
     */
    public function forceDeleted(Service $service): void
    {
        //
    }
}
