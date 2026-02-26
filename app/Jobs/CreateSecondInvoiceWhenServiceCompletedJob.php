<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Service;
use App\Models\Invoice;
use Illuminate\Support\Facades\Log;

class CreateSecondInvoiceWhenServiceCompletedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        // Job não precisa de parâmetros
    }

    /**
     * Execute the job.
     * 
     * Procura por serviços que foram finalizados e:
     * 1. Têm fatura vinculada tipo 50/50
     * 2. A fatura é a primeira (parent_invoice_id IS NULL)
     * 3. Ainda não tem fatura segunda criada
     * 
     * Então cria a fatura segunda com:
     * - Mesmo valor da primeira
     * - Data vencimento = hoje + 7 dias
     * - Vinculada ao mesmo serviço
     */
    public function handle(): void
    {
        try {
            // Busca serviços finalizados que:
            // 1. Status = completed
            // 2. Têm fatura vinculada
            // 3. A fatura não tem filhos (segunda não foi criada ainda)
            $completedServices = Service::where('status', 'completed')
                ->whereNotNull('invoice_id')
                ->with('invoice')
                ->get();

            if ($completedServices->isEmpty()) {
                Log::info('CreateSecondInvoiceWhenServiceCompletedJob: Nenhum serviço completado encontrado');
                return;
            }

            // Processa cada serviço
            foreach ($completedServices as $service) {
                try {
                    $invoice = $service->invoice;

                    // Valida se a fatura é 50/50 primeira
                    if (!$invoice || $invoice->type !== '50/50' || $invoice->parent_invoice_id !== null) {
                        continue;
                    }

                    // Verifica se já existe fatura segunda (filho)
                    $secondInvoice = Invoice::where('parent_invoice_id', $invoice->id)->first();
                    if ($secondInvoice) {
                        // Fatura segunda já foi criada
                        Log::info(
                            'CreateSecondInvoiceWhenServiceCompletedJob: Fatura segunda já existe',
                            [
                                'service_id' => $service->id,
                                'first_invoice_id' => $invoice->id,
                                'second_invoice_id' => $secondInvoice->id,
                            ]
                        );
                        continue;
                    }

                    // Cria fatura segunda
                    $newInvoice = Invoice::create([
                        'type' => '50/50',
                        'parent_invoice_id' => $invoice->id,
                        'service_id' => $service->id,
                        'company_id' => $invoice->company_id,
                        'lead_id' => $invoice->lead_id,
                        'user_company_id' => $invoice->user_company_id,
                        'hash' => bin2hex(random_bytes(16)),
                        'date' => now()->toDateString(),
                        'duedate' => now()->addDays(7)->toDateString(),
                        'status' => 'pending',
                        'subtotal' => $invoice->subtotal,
                        'total_tax' => $invoice->total_tax,
                        'total' => $invoice->total,
                        'value' => $invoice->value,
                        'coupon_discount' => $invoice->coupon_discount ?? 0,
                        'discount' => $invoice->discount ?? 0,
                        'discount_type' => $invoice->discount_type,
                        'clientnote' => 'Segunda parcela (50/50) - ' . ($invoice->clientnote ?? ''),
                        'adminnote' => $invoice->adminnote,
                        'collaborator_id' => $invoice->collaborator_id,
                        'addedfrom' => $invoice->addedfrom,
                    ]);

                    Log::info(
                        'CreateSecondInvoiceWhenServiceCompletedJob: Fatura segunda criada',
                        [
                            'service_id' => $service->id,
                            'first_invoice_id' => $invoice->id,
                            'second_invoice_id' => $newInvoice->id,
                            'duedate' => $newInvoice->duedate,
                            'value' => $newInvoice->value,
                        ]
                    );
                } catch (\Exception $e) {
                    Log::error(
                        'CreateSecondInvoiceWhenServiceCompletedJob: Erro ao processar serviço',
                        [
                            'service_id' => $service->id,
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString(),
                        ]
                    );
                }
            }

            Log::info(
                'CreateSecondInvoiceWhenServiceCompletedJob: Processamento concluído',
                [
                    'total_processados' => $completedServices->count(),
                ]
            );
        } catch (\Exception $e) {
            Log::error(
                'CreateSecondInvoiceWhenServiceCompletedJob: Erro crítico',
                [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]
            );
        }
    }
}
