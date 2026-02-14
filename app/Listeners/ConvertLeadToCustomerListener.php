<?php

namespace App\Listeners;

use App\Events\InvoicePaid;
use App\Services\ConvertLeadToCustomerService;
use Illuminate\Support\Facades\Log;

class ConvertLeadToCustomerListener
{
    public function __construct(private ConvertLeadToCustomerService $service)
    {
    }

    /**
     * Handle the event
     */
    public function handle(InvoicePaid $event): void
    {
        $invoice = $event->invoice;

        // Verificar se invoice tem lead vinculado
        if (!$invoice->lead_id) {
            Log::info("Invoice {$invoice->id} não possui Lead vinculado. Conversão cancelada.");
            return;
        }

        $lead = $invoice->lead;

        if (!$lead) {
            Log::warning("Lead {$invoice->lead_id} referenciado na Invoice {$invoice->id} não encontrado.");
            return;
        }

        Log::info("🔄 Tentando converter Lead {$lead->id} após pagamento de Invoice {$invoice->id}", [
            'lead_id' => $lead->id,
            'invoice_id' => $invoice->id,
            'lead_company_id' => $lead->company_id,
            'lead_converted' => $lead->converted,
            'lead_email' => $lead->email,
            'lead_name' => $lead->first_name . ' ' . $lead->last_name,
        ]);

        // Verificar se pode converter
        $canConvert = $this->service->canConvert($lead);

        if (!$canConvert['can_convert']) {
            Log::warning("Lead {$lead->id} não pode ser convertido: {$canConvert['reason']}", [
                'lead_id' => $lead->id,
                'reason' => $canConvert['reason'],
                'invoice_id' => $invoice->id,
            ]);
            return;
        }

        // Converter Lead em Cliente
        try {
            $converted = $this->service->convert($lead);

            if ($converted) {
                Log::info("✅ Lead {$lead->id} convertido com sucesso após pagamento da Invoice {$invoice->id}", [
                    'lead_id' => $lead->id,
                    'invoice_id' => $invoice->id,
                    'company_id' => $lead->company_id,
                ]);
            } else {
                Log::error("Falha ao converter Lead {$lead->id} após pagamento da Invoice {$invoice->id}", [
                    'lead_id' => $lead->id,
                    'invoice_id' => $invoice->id,
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Exceção ao converter Lead {$lead->id}: " . $e->getMessage(), [
                'lead_id' => $lead->id,
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
