<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Asaas;
use App\Models\Invoice;
use App\Services\AsaasClient;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CancelExpiredAsaasLinks extends Command
{
    protected $signature = 'asaas:cancel-expired-links';
    protected $description = 'Cancela pagamentos Asaas cujo link expirou e ainda estão pendentes.';

    public function handle(): int
    {
        $now = Carbon::now();
        $query = Asaas::whereNotNull('asaas_payment_id')
            ->whereNotNull('link_expires_at')
            ->where('link_expires_at', '<', $now)
            ->whereIn('status', ['PENDING', 'OVERDUE', 'WAITING']) // statuses still not confirmed
            ->whereHas('invoice', function($q) {
                $q->where(function($inner) {
                    $inner->whereNull('status')
                          ->orWhere('status', 'Pendente');
                });
            });

        $total = $query->count();
        if ($total === 0) {
            $this->info('Nenhum link expirado para cancelar.');
            return Command::SUCCESS;
        }

        $this->info("Processando {$total} faturas com link Asaas expirado...");
        $client = new AsaasClient();
        $processed = 0;

        $query->chunkById(50, function($asaasRecords) use ($client, &$processed) {
            foreach ($asaasRecords as $asaasRecord) {
                $paymentId = $asaasRecord->asaas_payment_id;
                if (!$paymentId) continue;
                
                $api = $client->cancelPayment($paymentId);
                if ($api['success']) {
                    $asaasRecord->status = 'CANCELLED';
                    $asaasRecord->save();
                    Log::info('Asaas payment cancelled due to expiration', ['invoice_id' => $asaasRecord->invoice_id, 'payment_id' => $paymentId]);
                } else {
                    Log::warning('Failed to cancel Asaas payment', ['invoice_id' => $asaasRecord->invoice_id, 'payment_id' => $paymentId, 'error' => $api['error'] ?? $api['status']]);
                }
                $processed++;
            }
        });

        $this->info("Finalizado. Links processados: {$processed}");
        return Command::SUCCESS;
    }
}
