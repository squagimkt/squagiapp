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

        // Verificar se pode converter
        $canConvert = $this->service->canConvert($lead);

        if (!$canConvert['can_convert']) {
            Log::info("Lead {$lead->id} não pode ser convertido: {$canConvert['reason']}");
            return;
        }

        // Converter Lead em Cliente
        $converted = $this->service->convert($lead);

        if ($converted) {
            Log::info("Lead {$lead->id} convertido com sucesso após pagamento da Invoice {$invoice->id}");
        } else {
            Log::error("Falha ao converter Lead {$lead->id} após pagamento da Invoice {$invoice->id}");
        }
    }
}
