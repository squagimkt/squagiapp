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
     */
    public function createLink(Invoice $invoice, Request $request)
    {
        if (!$invoice->canReceivePayments()) {
            return response()->json(['message' => 'Esta fatura não pode receber link de pagamento.'], 422);
        }

        // Get customer ID from request or company
        $customerId = $request->input('customer_id');
        
        if (!$customerId && $invoice->company) {
            $customerId = $invoice->company->asaas_customer_id;
        }
        
        // If still no customer ID, return error
        if (!$customerId) {
            return response()->json([
                'message' => 'Cliente Asaas não configurado. Configure asaas_customer_id na empresa.',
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

        // Persist fields in Asaas table
        $asaas = Asaas::updateOrCreate(
            ['invoice_id' => $invoice->id],
            [
                'company_id' => $invoice->company_id,
                'lead_id' => $invoice->lead_id,
                'asaas_payment_id' => $paymentId,
                'asaas_customer_id' => $customerId,
                'asaas_invoice_url' => $invoiceUrl,
                'status' => $status,
                'payload' => $paymentData,
                'link_expires_at' => now()->addMinutes(15),
            ]
        );

        return response()->json([
            'success' => true,
            'link' => $invoiceUrl,
            'payment_id' => $paymentId,
            'status' => $status,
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

            // // 5. FIND ASAAS RECORD
            // $asaasRecord = Asaas::where('asaas_payment_id', $paymentId)->first();
            // if (!$asaasRecord) {
            //     Log::warning('Asaas payment not found in database', [
            //         'payment_id' => $paymentId,
            //         'status' => $newStatus
            //     ]);
            //     return response()->json(['message' => 'Payment record not found'], 404);
            // }
            // 5. FIND ASAAS RECORD - Multiple strategies
            $asaasRecord = Asaas::where('asaas_payment_id', $paymentId)->first();
            
            // Strategy 2: Try to find by external_reference
            if (!$asaasRecord) {
                $externalRef = $payload['payment']['externalReference'] ?? null;
                if ($externalRef) {
                    $asaasRecord = Asaas::where('external_reference', $externalRef)->first();
                    
                    if ($asaasRecord) {
                        Log::info('✓ Found Asaas record by external_reference', [
                            'payment_id' => $paymentId,
                            'external_reference' => $externalRef,
                            'invoice_id' => $asaasRecord->invoice_id,
                        ]);
                    }
                }
            }
            
            // Strategy 3: Try to find by pixQrCodeId (for static QR codes!)
            if (!$asaasRecord) {
                $pixQrCodeId = $payload['payment']['pixQrCodeId'] ?? null;
                if ($pixQrCodeId) {
                    $asaasRecord = Asaas::where('asaas_qrcode_id', $pixQrCodeId)->first();
                    
                    if ($asaasRecord) {
                        Log::info('✓ Found Asaas record by pixQrCodeId (STATIC QR CODE)', [
                            'payment_id' => $paymentId,
                            'pixQrCodeId' => $pixQrCodeId,
                            'invoice_id' => $asaasRecord->invoice_id,
                        ]);
                    }
                }
            }

            if (!$asaasRecord) {
                Log::warning('Asaas payment not found - Returning 200 to clear queue', [
                    'payment_id' => $paymentId,
                    'status' => $newStatus,
                    'external_reference' => $payload['payment']['externalReference'] ?? null,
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
                $this->handleStatusChange($invoice, $asaasRecord, $oldStatus, $newStatus, $value, $paymentId);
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

                    $service->recordPayment($invoice, [
                        'value' => $amount,
                        'paymentmethod' => 'asaas_link',
                        'paymentmode' => 'asaas',
                        'transactionid' => $paymentId,
                        'note' => "Pagamento Asaas automático (status: {$newStatus})"
                    ]);

                    Log::info('✓ Payment recorded successfully', [
                        'invoice_id' => $invoice->id,
                        'amount' => $amount
                    ]);

                    // Check if this invoice is from a Lead with full data - if so, convert to customer
                    if ($invoice->lead && $invoice->lead->full_data_filled && !$invoice->lead->company_id) {
                        $lead = $invoice->lead;
                        try {
                            $conversionService = app(\App\Services\ConvertLeadToCustomerService::class);
                            $conversionService->convert($lead);

                            Log::info('✓ Lead converted to customer on first payment', [
                                'lead_id' => $lead->id,
                                'company_id' => $lead->company_id,
                                'invoice_id' => $invoice->id
                            ]);
                        } catch (\Exception $e) {
                            Log::error('Failed to convert lead to customer', [
                                'lead_id' => $lead->id,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Failed to record payment', [
                        'invoice_id' => $invoice->id,
                        'error' => $e->getMessage(),
                        'asaas_status' => $newStatus
                    ]);
                }
            } else {
                Log::info('Invoice cannot receive more payments', [
                    'invoice_id' => $invoice->id,
                    'balance' => $invoice->balance_amount,
                    'status' => $invoice->status
                ]);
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
