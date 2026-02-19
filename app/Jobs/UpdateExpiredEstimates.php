<?php

namespace App\Jobs;

use App\Models\Estimate;
use App\Enums\StatusEnum;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class UpdateExpiredEstimates
{
    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Use Carbon com timezone de São Paulo para comparação correta
            $today = Carbon::now('America/Sao_Paulo')->format('Y-m-d');
            
            Log::info("🔍 UpdateExpiredEstimates: Verificando orçamentos com vencimento antes de {$today}");
            
            // Find all pending estimates with duedate < today and update to expired
            $updated = Estimate::where('status', StatusEnum::ESTIMATE_PENDING)
                ->whereNotNull('duedate')
                ->whereRaw('DATE(duedate) < ?', [$today])
                ->update(['status' => StatusEnum::ESTIMATE_EXPIRED]);
            
            if ($updated > 0) {
                Log::info("✅ UpdateExpiredEstimates: {$updated} orçamentos foram marcados como vencidos");
            } else {
                Log::info("ℹ️  UpdateExpiredEstimates: Nenhum orçamento para atualizar");
            }
        } catch (\Exception $e) {
            Log::error('❌ Erro ao atualizar orçamentos vencidos: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}
