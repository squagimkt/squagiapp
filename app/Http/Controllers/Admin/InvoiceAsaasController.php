<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Asaas;
use App\Services\AsaasClient;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;


class InvoiceAsaasController extends Controller
{
    /**
     * @var AsaasClient
     */
    protected $asaasClient;

    public function __construct(AsaasClient $asaasClient)
    {
        $this->asaasClient = $asaasClient;
    }
    /**
     * Create or refresh a hosted Asaas payment link for a pending invoice.
     * Uses a static customer ID or company ID from Asaas.
     * Also supports invoices linked to leads.
     */
    public function createLink(Invoice $invoice, Request $request)
    {
        if (!$invoice->canReceivePayments()) {
            return response()->json(['message' => 'Esta fatura não pode receber link de pagamento.'], 422);
        }

        // Get customer ID from request or company or from config (for leads)
        $customerId = $request->input('customer_id');
        
        // Priority 1: From request
        if (!$customerId && $invoice->company) {
            // Priority 2: From company
            $customerId = $invoice->company->asaas_customer_id;
        }
        
        // Priority 3: From config (default for leads)
        if (!$customerId) {
            $customerId = config('services.asaas.default_customer_id');
        }
        
        // If still no customer ID, return error
        if (!$customerId) {
            return response()->json([
                'message' => 'Cliente Asaas não configurado. Configure asaas_customer_id na empresa ou default_customer_id no .env',
            ], 422);
        }

        $value = (float) $invoice->total;
        $description = 'Fatura #' . $invoice->id;
        $dueDate = $invoice->duedate ? Carbon::parse($invoice->duedate)->format('Y-m-d') : null;

        $api = $this->asaasClient->createPaymentLink($customerId, $value, $description, $dueDate);

        if (!$api['success']) {
            return response()->json([
                'message' => 'Falha ao criar link de pagamento Asaas',
                'error' => $api['error'],
                'data' => $api['data']
            ], 500);
        }

        $paymentData = $api['data'];
        $paymentId = $paymentData['id'] ?? null;
        $invoiceUrl = $paymentData['invoiceUrl'] ?? null;
        $status = $paymentData['status'] ?? null;

        // Persist fields in Asaas table - supports both company and lead invoices
        $asaas = Asaas::updateOrCreate(
            ['invoice_id' => $invoice->id],
            [
                'company_id' => $invoice->company_id,
                'lead_id' => $invoice->lead_id,  // Support for lead-based invoices
                'asaas_payment_id' => $paymentId,
                'asaas_customer_id' => $customerId,
                'asaas_invoice_url' => $invoiceUrl,
                'status' => $status,
                'payload' => $paymentData,
                'link_expires_at' => now()->addMinutes(15),
            ]
        );

        Log::info('✓ Asaas payment link created', [
            'invoice_id' => $invoice->id,
            'lead_id' => $invoice->lead_id,
            'company_id' => $invoice->company_id,
            'payment_id' => $paymentId,
            'customer_id' => $customerId,
        ]);

        return response()->json([
            'success' => true,
            'link' => $invoiceUrl,
            'payment_id' => $paymentId,
            'status' => $status,
            'customer_id' => $customerId,
        ]);
    }

    /**
     * Webhook endpoint to receive payment status updates from Asaas.
     * Automatically updates invoice payment status when payment is received.
     * 
     * Asaas Payment Statuses:
     * - PENDING: Link gerado mas não pago
     * - CONFIRMED: Confirmado para pagamento
     * - OVERDUE: Vencido (não pago no prazo)
     * - RECEIVED: Pagamento recebido
     * - RECEIVED_IN_CASH: Pagamento em dinheiro
     * - RECEIVED_PIX: Pagamento via PIX
     * - CREDITED: Crédito processado
     * - REFUNDED: Reembolsado
     * - CANCELLED: Cancelado
     */
    public function webhook(Request $request)
    {
        // CÓDIGO TEMPORÁRIO PARA FORÇAR O SUCESSO DO TESTE
        // return response()->json(['success' => true, 'message' => 'TESTE DE CONEXÃO OK'], 200);
        // FIM DO CÓDIGO TEMPORÁRIO
        // 1. VALIDATE WEBHOOK SIGNATURE
        if (!$this->validateWebhookSignature($request)) {
            Log::warning('Asaas webhook rejected: Invalid signature', [
                'headers' => $request->headers->all(),
                'remote_ip' => $request->ip()
            ]);
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // 2. LOG THE WEBHOOK
        $payload = $request->all();
        Log::info('✓ Asaas webhook received (valid signature)', [
            'event' => $payload['event'] ?? null,
            'id' => $payload['id'] ?? null,
            'payment_id' => $payload['payment']['id'] ?? null,
            'payment_status' => $payload['payment']['status'] ?? null,
        ]);

        // 3. VALIDATE PAYLOAD
        $payment = $payload['payment'] ?? null;
        if (!$payment || empty($payment['id'])) {
            Log::error('Asaas webhook invalid payload', ['payload' => $payload]);
            return response()->json(['message' => 'Invalid payload'], 422);
        }

        try {
            // 4. EXTRACT PAYMENT DATA
            $paymentId = $payment['id'];
            $newStatus = strtoupper($payment['status'] ?? '');
            $value = isset($payment['value']) ? (float)$payment['value'] : null;
            $description = $payment['description'] ?? null;
            $customerId = $payload['payment']['customer'] ?? null;

            Log::info('Webhook step 4: Extracted payment data', [
                'payment_id' => $paymentId,
                'status' => $newStatus,
                'value' => $value,
                'customer_id' => $customerId,
            ]);

            // 5. FIND ASAAS RECORD - Multiple strategies
            $asaasRecord = null;
            
            // Strategy 1: Find by payment_id
            try {
                $asaasRecord = Asaas::where('asaas_payment_id', $paymentId)->first();
                if ($asaasRecord) {
                    Log::info('✓ Strategy 1: Found by payment_id', [
                        'payment_id' => $paymentId,
                        'invoice_id' => $asaasRecord->invoice_id,
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Strategy 1 failed', ['error' => $e->getMessage()]);
            }
            
            // Strategy 2: Try to find by external_reference
            if (!$asaasRecord) {
                try {
                    $externalRef = $payload['payment']['externalReference'] ?? null;
                    if ($externalRef) {
                        $asaasRecord = Asaas::where('external_reference', $externalRef)->first();
                        
                        if ($asaasRecord) {
                            Log::info('✓ Strategy 2: Found by external_reference', [
                                'payment_id' => $paymentId,
                                'external_reference' => $externalRef,
                                'invoice_id' => $asaasRecord->invoice_id,
                            ]);
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Strategy 2 failed', ['error' => $e->getMessage()]);
                }
            }
            
            // Strategy 3: Try to find by pixQrCodeId (for static QR codes!)
            if (!$asaasRecord) {
                try {
                    $pixQrCodeId = $payload['payment']['pixQrCodeId'] ?? null;
                    if ($pixQrCodeId) {
                        $asaasRecord = Asaas::where('asaas_qrcode_id', $pixQrCodeId)->first();
                        
                        if ($asaasRecord) {
                            Log::info('✓ Strategy 3: Found by pixQrCodeId', [
                                'payment_id' => $paymentId,
                                'pixQrCodeId' => $pixQrCodeId,
                                'invoice_id' => $asaasRecord->invoice_id,
                            ]);
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Strategy 3 failed', ['error' => $e->getMessage()]);
                }
            }

            // Strategy 4: Try to find by customer ID - Look for open invoices linked to LEADS
            if (!$asaasRecord) {
                try {
                    if ($customerId) {
                        Log::debug('Strategy 4: Searching for Asaas by customer_id + lead', [
                            'customer_id' => $customerId,
                        ]);
                        
                        // Find Asaas record with this customer that has a pending/open invoice and is linked to a lead
                        $asaasRecord = Asaas::where('asaas_customer_id', $customerId)
                            ->whereNotNull('lead_id')
                            ->whereHas('invoice', function($q) {
                                $q->where('status', '!=', 'paid')
                                  ->where('status', '!=', 'cancelled');
                            })
                            ->orderBy('created_at', 'desc')
                            ->first();
                        
                        if ($asaasRecord) {
                            Log::info('✓ Strategy 4: Found by customer ID (LEAD)', [
                                'payment_id' => $paymentId,
                                'customer_id' => $customerId,
                                'lead_id' => $asaasRecord->lead_id,
                                'invoice_id' => $asaasRecord->invoice_id,
                            ]);
                        } else {
                            Log::debug('Strategy 4: No Asaas record found by customer ID + lead');
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Strategy 4 failed', [
                        'error' => $e->getMessage(),
                        'customer_id' => $customerId,
                        'trace' => $e->getTraceAsString(),
                    ]);
                }
            }

            // Strategy 5: Try to find by customer ID + description pattern (auto-generated PIX from Asaas)
            if (!$asaasRecord) {
                try {
                    // If description contains "recebido" (auto-generated PIX pattern from Asaas)
                    if ($customerId && $description && strpos(strtolower($description), 'recebido') !== false) {
                        // Find any open Asaas record with this customer linked to a lead
                        $asaasRecord = Asaas::where('asaas_customer_id', $customerId)
                            ->whereNotNull('lead_id')
                            ->where('status', '!=', 'RECEIVED')
                            ->where('status', '!=', 'CONFIRMED')
                            ->where('status', '!=', 'CREDITED')
                            ->orderBy('created_at', 'desc')
                            ->first();
                        
                        if ($asaasRecord) {
                            Log::info('✓ Strategy 5: Found by auto-generated PIX pattern', [
                                'payment_id' => $paymentId,
                                'customer_id' => $customerId,
                                'description' => $description,
                                'lead_id' => $asaasRecord->lead_id,
                                'invoice_id' => $asaasRecord->invoice_id,
                            ]);
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Strategy 5 failed', ['error' => $e->getMessage()]);
                }
            }

            // Strategy 6: Fallback - Create new Asaas record for open lead invoice if payment is RECEIVED
            if (!$asaasRecord) {
                try {
                    if ($newStatus === 'RECEIVED' || $newStatus === 'RECEIVED_PIX') {
                        // Try to find ANY open invoice linked to a lead that we can match this payment to
                        $invoice = Invoice::whereNotNull('lead_id')
                            ->where('status', '!=', 'paid')
                            ->where('status', '!=', 'cancelled')
                            ->orderBy('created_at', 'desc')
                            ->first();

                        if ($invoice) {
                            // Create new Asaas record linking this payment to the lead
                            $asaasRecord = new Asaas([
                                'invoice_id' => $invoice->id,
                                'company_id' => $invoice->company_id,
                                'lead_id' => $invoice->lead_id,
                                'asaas_payment_id' => $paymentId,
                                'asaas_customer_id' => $customerId,
                                'asaas_qrcode_id' => $payload['payment']['pixQrCodeId'] ?? null,
                                'external_reference' => $payload['payment']['externalReference'] ?? null,
                                'status' => $newStatus,
                                'payload' => $payment,
                            ]);
                            $asaasRecord->save();

                            Log::info('✓ Strategy 6: Created Asaas record from webhook (LEAD FALLBACK)', [
                                'payment_id' => $paymentId,
                                'lead_id' => $invoice->lead_id,
                                'invoice_id' => $invoice->id,
                                'customer_id' => $customerId,
                            ]);
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Strategy 6 failed', ['error' => $e->getMessage()]);
                }
            }

            if (!$asaasRecord) {
                Log::warning('Asaas payment not found - Returning 200 to clear queue', [
                    'payment_id' => $paymentId,
                    'status' => $newStatus,
                    'external_reference' => $payload['payment']['externalReference'] ?? null,
                    'customer_id' => $customerId,
                ]);

                // MUDANÇA AQUI: Retorne 200 em vez de 404 para limpar o "lixo" antigo da fila
                return response()->json(['message' => 'Payment record not found, ignored.'], 200);
            }
            
            // If we found record by external_reference but don't have asaas_payment_id yet, save it
            if (!$asaasRecord->asaas_payment_id && $paymentId) {
                $asaasRecord->asaas_payment_id = $paymentId;
                $asaasRecord->save();
                
                Log::info('✓ Updated asaas_payment_id from webhook', [
                    'asaas_id' => $asaasRecord->id,
                    'asaas_payment_id' => $paymentId,
                ]);
            }

            // 6. FIND INVOICE
            $invoice = $asaasRecord->invoice;
            if (!$invoice) {
                Log::error('Invoice not found for Asaas payment', [
                    'asaas_id' => $asaasRecord->id,
                    'payment_id' => $paymentId
                ]);
                return response()->json(['message' => 'Invoice not found'], 404);
            }

            // 7. CHECK FOR STATUS CHANGE
            $oldStatus = $asaasRecord->status;
            $statusChanged = $oldStatus !== $newStatus;

            // 8. UPDATE ASAAS RECORD
            $asaasRecord->status = $newStatus;
            $asaasRecord->payload = $payment;
            $asaasRecord->save();

            Log::info('Asaas record updated', [
                'invoice_id' => $invoice->id,
                'payment_id' => $paymentId,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'status_changed' => $statusChanged
            ]);

            // 9. HANDLE STATUS CHANGES
            if ($statusChanged) {
                try {
                    $this->handleStatusChange($invoice, $asaasRecord, $oldStatus, $newStatus, $value, $paymentId);
                } catch (\Exception $e) {
                    Log::error('Error handling status change', [
                        'invoice_id' => $invoice->id,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                    throw $e;
                }
            }

            // 10. LOG SUCCESS
            Log::info('✓ Asaas webhook processed successfully', [
                'invoice_id' => $invoice->id,
                'payment_id' => $paymentId,
                'new_status' => $newStatus
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Webhook processed',
                'invoice_id' => $invoice->id,
                'status' => $newStatus
            ]);
        } catch (\Exception $e) {
            Log::error('Asaas webhook processing error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'payload' => $payload
            ]);
            return response()->json(['message' => 'Processing error'], 500);
        }
    }

    /**
     * Validate the webhook signature from Asaas
     */
    // private function validateWebhookSignature(Request $request): bool
    // {
    //     $secret = config('services.asaas.webhook_secret');

    //     // If no secret configured, warn but still accept (development mode)
    //     if (!$secret) {
    //         Log::warning('Asaas webhook secret not configured - accepting all webhooks (DEVELOPMENT MODE)');
    //         return true;
    //     }

    //     // Try different signature headers that Asaas might use
    //     $signatures = [
    //         $request->header('X-Asaas-Signature'),
    //         $request->header('X-Hook-Signature'),
    //         $request->header('X-Signature'),
    //     ];

    //     $raw = $request->getContent();

    //     foreach ($signatures as $signature) {
    //         if ($signature) {
    //             $computed = hash_hmac('sha256', $raw, $secret);
    //             if (hash_equals($computed, $signature)) {
    //                 Log::info('✓ Webhook signature validated');
    //                 return true;
    //             }
    //         }
    //     }

    //     // Fallback: check shared secret header
    //     $provided = $request->header('X-Asaas-Webhook-Secret');
    //     if ($provided && hash_equals($secret, $provided)) {
    //         Log::info('✓ Webhook secret header validated');
    //         return true;
    //     }

    //     return false;
    // }
    private function validateWebhookSignature(Request $request): bool
    {
        // Se estiver em ambiente local, aceite (REMOVE ESTE BLOCO APÓS O TESTE)
        // if (app()->environment('local') || app()->environment('staging')) {
        //     return true;
        // }
        $secret = trim(config('services.asaas.webhook_secret'));
        $providedToken = $request->header('Asaas-Access-Token');

        // Se o segredo não estiver configurado, falha (O seu código original falha aqui)
        if (!$secret) {
            return false;
        }

        // Apenas compara o token enviado no cabeçalho com o token configurado
        if ($providedToken === $secret) {
            Log::info('✓ Webhook access token validated');
            return true;
        }

        Log::warning('Asaas webhook rejected: Invalid Asaas-Access-Token');
        return false;
    }

    /**
     * Handle status changes in Asaas payment
     */
    private function handleStatusChange(Invoice $invoice, Asaas $asaasRecord, string $oldStatus, string $newStatus, ?float $value, string $paymentId): void
    {
        Log::info('Processing Asaas status change', [
            'invoice_id' => $invoice->id,
            'old_status' => $oldStatus,
            'new_status' => $newStatus
        ]);

        // Payment received statuses that should trigger invoice payment recording
        $paidStatuses = ['CONFIRMED', 'RECEIVED', 'RECEIVED_IN_CASH', 'RECEIVED_PIX', 'CREDITED'];

        // Refund/cancel statuses
        $refundedStatuses = ['REFUNDED', 'CANCELLED'];

        // Payment received - record it
        if (in_array($newStatus, $paidStatuses)) {
            try {
                if ($invoice->canReceivePayments()) {
                    $amount = $value ?? $invoice->total;

                    Log::info('Recording payment for invoice', [
                        'invoice_id' => $invoice->id,
                        'amount' => $amount,
                        'payment_id' => $paymentId,
                        'asaas_status' => $newStatus
                    ]);

                    try {
                        // CORREÇÃO: Usar o container do Laravel para resolver o serviço
                        $service = app(\App\Services\InvoiceService::class);
                        
                        // Extract payment method from Asaas billing type
                        $billingType = $payment['billingType'] ?? 'UNKNOWN';
                        $paymentMethod = strtolower($billingType); // PIX -> pix, CREDIT_CARD -> credit_card, etc

                        $service->recordPayment($invoice, [
                            'value' => $amount,
                            'paymentmethod' => $paymentMethod,
                            'paymentmode' => 'asaas',
                            'transactionid' => $paymentId,
                            'note' => "Pagamento Asaas automático via {$billingType} (status: {$newStatus})"
                        ]);

                        Log::info('✓ Payment recorded successfully', [
                            'invoice_id' => $invoice->id,
                            'amount' => $amount
                        ]);

                        // Lead conversion is now handled automatically by InvoiceObserver
                        // when invoice status is changed to 'paid' and lead has company_id

                    } catch (\Exception $e) {
                        Log::error('Failed to record payment in service', [
                            'invoice_id' => $invoice->id,
                            'error' => $e->getMessage(),
                            'asaas_status' => $newStatus,
                            'trace' => $e->getTraceAsString(),
                        ]);
                        throw $e;
                    }
                } else {
                    Log::info('Invoice cannot receive more payments', [
                        'invoice_id' => $invoice->id,
                        'balance' => $invoice->balance_amount,
                        'status' => $invoice->status
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Error in payment recording flow', [
                    'invoice_id' => $invoice->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                throw $e;
            }
        }

        // Payment refunded - reverse payment if needed
        if (in_array($newStatus, $refundedStatuses)) {
            Log::info('Payment refunded or cancelled', [
                'invoice_id' => $invoice->id,
                'payment_id' => $paymentId,
                'status' => $newStatus
            ]);
            // TODO: Implement payment reversal logic if needed
        }

        // Overdue payment
        if ($newStatus === 'OVERDUE' && $oldStatus !== 'OVERDUE') {
            Log::warning('Payment link expired or overdue', [
                'invoice_id' => $invoice->id,
                'payment_id' => $paymentId
            ]);
            // TODO: Send notification to customer about overdue payment
        }
    }
}
