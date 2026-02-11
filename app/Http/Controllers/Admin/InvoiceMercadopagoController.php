<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Mercadopago;
use App\Services\MercadopagoClient;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class InvoiceMercadopagoController extends Controller
{
    /**
     * @var MercadopagoClient
     */
    protected $mercadopagoClient;

    public function __construct(MercadopagoClient $mercadopagoClient)
    {
        $this->mercadopagoClient = $mercadopagoClient;
    }

    /**
     * Create or refresh a Mercado Pago payment link for a pending invoice.
     */
    public function createLink(Invoice $invoice, Request $request)
    {
        if (!$invoice->canReceivePayments()) {
            return response()->json(['message' => 'Esta fatura não pode receber link de pagamento.'], 422);
        }

        $value = (float) $invoice->total;
        $description = 'Fatura #' . $invoice->number;

        $api = $this->mercadopagoClient->createPaymentLink($value, $description, $invoice->hash);

        if (!$api['success']) {
            return response()->json([
                'message' => 'Falha ao criar link de pagamento Mercado Pago',
                'error' => $api['error'],
                'data' => $api['data']
            ], 500);
        }

        $paymentData = $api['data'];
        $preferenceId = $paymentData['id'] ?? null;
        $paymentLink = $paymentData['init_point'] ?? null;
        $status = $paymentData['status'] ?? null;

        // Persist fields in Mercadopago table
        $mercadopago = Mercadopago::updateOrCreate(
            ['invoice_id' => $invoice->id],
            [
                'company_id' => $invoice->company_id,
                'preference_id' => $preferenceId,
                'payment_link' => $paymentLink,
                'status' => $status,
                'payload' => $paymentData,
                'link_expires_at' => now()->addDays(30),
            ]
        );

        return response()->json([
            'success' => true,
            'link' => $paymentLink,
            'preference_id' => $preferenceId,
            'status' => $status,
        ]);
    }

    /**
     * Create a transparent PIX payment (Orders API - no redirect)
     */
    public function createPixTransparent(Invoice $invoice, Request $request)
    {
        if (!$invoice->canReceivePayments()) {
            return response()->json(['message' => 'Esta fatura não pode receber pagamento via PIX.'], 422);
        }

        $value = (float) $invoice->total;
        $description = 'Fatura #' . $invoice->number;
        
        // Get payer email from related records
        $payerEmail = 'customer@example.com';
        if ($invoice->company && $invoice->company->user && $invoice->company->user->email) {
            $payerEmail = $invoice->company->user->email;
        } elseif ($invoice->lead && $invoice->lead->email) {
            $payerEmail = $invoice->lead->email;
        }

        $api = $this->mercadopagoClient->createPixOrder([
            'amount' => $value,
            'description' => $description,
            'external_reference' => $invoice->hash,
            'product_id' => 'invoice-' . $invoice->id,
            'payer_email' => $payerEmail,
        ]);

        Log::info('createPixTransparent API Response', [
            'success' => $api['success'],
            'data' => $api['data'] ?? null,
            'error' => $api['error'] ?? null,
        ]);

        if (!$api['success']) {
            return response()->json([
                'message' => 'Falha ao criar QR Code PIX',
                'error' => $api['error'],
                'data' => $api['data']
            ], 500);
        }

        $paymentData = $api['data'];
        $orderId = $paymentData['order_id'] ?? null;
        $paymentId = $paymentData['payment_id'] ?? null;

        Log::info('createPixTransparent Payment Data', [
            'qr_code' => $paymentData['qr_code'] ?? 'MISSING',
            'qr_code_base64' => $paymentData['qr_code_base64'] ? 'EXISTS (length: ' . strlen($paymentData['qr_code_base64']) . ')' : 'MISSING',
            'copy_paste_code' => $paymentData['copy_paste_code'] ?? 'MISSING',
        ]);

        // Persist fields in Mercadopago table with external reference
        $mercadopago = Mercadopago::updateOrCreate(
            ['invoice_id' => $invoice->id],
            [
                'company_id' => $invoice->company_id,
                'payment_id' => $paymentId,
                'order_id' => $orderId,
                'external_reference' => $invoice->hash,
                'qr_code' => $paymentData['qr_code'] ?? null,
                'qr_code_url' => $paymentData['qr_code_base64'] ?? null,
                'status' => $paymentData['status'] ?? 'pending',
                'payload' => $paymentData,
                'link_expires_at' => $paymentData['expires_at'] ? \Carbon\Carbon::parse($paymentData['expires_at']) : now()->addHours(1),
            ]
        );

        Log::info('✓ Mercadopago PIX QR Code saved to database', [
            'invoice_id' => $invoice->id,
            'order_id' => $orderId,
            'external_reference' => $invoice->hash,
        ]);

        return response()->json([
            'success' => true,
            'order_id' => $orderId,
            'payment_id' => $paymentId,
            'qr_code' => $paymentData['qr_code'],
            'qr_code_base64' => $paymentData['qr_code_base64'],
            'copy_paste_code' => $paymentData['copy_paste_code'],
            'expires_at' => $paymentData['expires_at'],
        ]);
    }

    /**
     * Webhook endpoint to receive payment status updates from Mercado Pago.
     * Automatically updates invoice payment status when payment is received.
     * Para PIX Transparente (direct /v1/payments endpoint)
     */
    public function webhook(Request $request)
    {
        // Log everything to diagnose 404
        \Log::info('=== MERCADO PAGO WEBHOOK DEBUG ===');
        \Log::info('Headers:', $request->headers->all());
        \Log::info('Body:', ['body' => $request->getContent()]);
        \Log::info('Payload:', $request->all());
        
        // Validate webhook signature for security
        $signature = $request->header('x-signature');
        $timestamp = $request->header('x-timestamp');
        
        \Log::info('Signature check:', [
            'signature_header_exists' => $signature ? 'yes' : 'no',
            'timestamp_header_exists' => $timestamp ? 'yes' : 'no',
            'signature_value' => substr($signature ?? '', 0, 20) . '...'
        ]);
        
        if (!$this->verifyMercadopagoSignature($request->getContent(), $signature, $timestamp)) {
            \Log::warning('Invalid Mercado Pago webhook signature');
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $payload = $request->all();
        
        Log::info('Mercado Pago webhook received', ['payload' => $payload]);

        // Validate payload structure
        if (empty($payload['type']) || empty($payload['data'])) {
            Log::warning('Mercado Pago webhook invalid payload', ['payload' => $payload]);
            return response()->json(['message' => 'Invalid payload'], 422);
        }

        try {
            $type = $payload['type'];
            $data = $payload['data'];

            // Only process payment notifications
            if ($type !== 'payment') {
                Log::info('Mercado Pago webhook ignored non-payment type', ['type' => $type]);
                return response()->json(['message' => 'Not a payment notification'], 200);
            }

            $paymentId = $data['id'] ?? null;
            if (!$paymentId) {
                Log::warning('Mercado Pago webhook missing payment ID');
                return response()->json(['message' => 'Missing payment ID'], 422);
            }

            // 1. TRY FIND BY payment_id or order_id IN TABLE FIRST (FAST PATH)
            $mercadopago = Mercadopago::where('payment_id', $paymentId)
                ->orWhere('order_id', $paymentId)
                ->first();

            if ($mercadopago) {
                $invoice = $mercadopago->invoice;
                
                Log::info('✓ Found Mercadopago record in database', [
                    'payment_id' => $paymentId,
                    'invoice_id' => $invoice->id,
                    'source' => 'database'
                ]);
            } else {
                // 2. FALLBACK: Get payment details from Mercado Pago API
                $paymentDetails = $this->mercadopagoClient->getPayment($paymentId);
                
                if (!$paymentDetails['success']) {
                    Log::warning('Failed to fetch Mercado Pago payment details', ['payment_id' => $paymentId]);
                    return response()->json(['message' => 'Failed to fetch payment details'], 500);
                }

                $payment = $paymentDetails['data'];
                $externalReference = $payment['external_reference'] ?? null;

                // Find invoice by external_reference (hash)
                $invoice = Invoice::where('hash', $externalReference)->first();
                if (!$invoice) {
                    Log::warning('Mercado Pago invoice not found by external_reference', [
                        'external_reference' => $externalReference,
                        'payment_id' => $paymentId
                    ]);
                    return response()->json(['message' => 'Invoice not found'], 200); // Return 200 to clear queue
                }

                // Create or find Mercada Pago record
                $mercadopago = Mercadopago::where('invoice_id', $invoice->id)->first();
                if (!$mercadopago) {
                    $mercadopago = new Mercadopago();
                    $mercadopago->invoice_id = $invoice->id;
                    $mercadopago->company_id = $invoice->company_id;
                }
                
                Log::info('✓ Found Mercadopago record by external_reference', [
                    'payment_id' => $paymentId,
                    'external_reference' => $externalReference,
                    'invoice_id' => $invoice->id,
                    'source' => 'api'
                ]);
            }

            // Both paths reach here with valid $mercadopago and $invoice
            $payment = $paymentDetails['data'] ?? $mercadopago->payload;
            $newStatus = strtolower($payment['status'] ?? '');
            $amount = $payment['transaction_amount'] ?? null;

            // Update Mercada Pago record
            $mercadopago->payment_id = $paymentId;
            $mercadopago->order_id = $paymentId;
            $mercadopago->status = $newStatus;
            $mercadopago->payload = $payment;
            $mercadopago->save();

            Log::info('✓ Mercadopago record updated', [
                'invoice_id' => $invoice->id,
                'payment_id' => $paymentId,
                'status' => $newStatus
            ]);

            // Update invoice payment status
            $this->updateInvoicePayment($invoice, $newStatus, $amount, $paymentId);

            return response()->json(['success' => true, 'message' => 'Payment processed']);
        } catch (\Exception $e) {
            Log::error('Mercado Pago webhook error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Verify Mercado Pago webhook signature using HMAC-SHA256
     * https://www.mercadopago.com.br/developers/pt/docs/checkout-api/how-tos/webhook-signature-validation
     */
    private function verifyMercadopagoSignature(?string $body, ?string $signature, ?string $timestamp): bool
    {
        // TEMPORARY: Allow webhook through for testing
        if (config('app.env') === 'production' && env('MERCADOPAGO_TEST_WEBHOOK') === 'true') {
            \Log::warning('⚠️ MERCADO PAGO WEBHOOK SIGNATURE VALIDATION DISABLED FOR TESTING');
            return true;
        }
        
        $secret = config('services.mercadopago.webhook_secret');
        
        // If no secret is configured, allow the request (backward compatibility)
        // but log a warning
        if (!$secret) {
            \Log::warning('MERCADOPAGO_WEBHOOK_SECRET not configured. Set it in .env for security.');
            return true;
        }
        
        // If signature or timestamp is missing, reject
        if (!$signature || !$timestamp) {
            \Log::warning('Mercado Pago webhook missing signature or timestamp');
            return false;
        }

        // Create the signed string: timestamp.body
        $signedString = "{$timestamp}.{$body}";
        
        // Generate the expected hash using HMAC-SHA256
        $hash = hash_hmac('sha256', $signedString, $secret);
        $expectedSignature = "sha256={$hash}";
        
        // Use constant-time comparison to prevent timing attacks
        $isValid = hash_equals($expectedSignature, $signature);
        
        if (!$isValid) {
            \Log::warning('Mercado Pago signature mismatch', [
                'expected' => substr($expectedSignature, 0, 20) . '...',
                'received' => substr($signature, 0, 20) . '...'
            ]);
        }
        
        return $isValid;
    }

    /**
     * Update invoice payment status based on Mercado Pago status
     */
    private function updateInvoicePayment(Invoice $invoice, string $mercadopagoStatus, ?float $amount, string $paymentId)
    {
        $statusMap = Mercadopago::paymentStatusMap();
        $invoiceStatus = $statusMap[$mercadopagoStatus] ?? 'pending';

        // Status that indicate payment received
        $paidStatuses = ['approved'];
        $pendingStatuses = ['pending', 'authorized', 'in_process', 'in_mediation'];
        $failedStatuses = ['rejected', 'cancelled'];
        $refundedStatuses = ['refunded', 'charge_back'];

        if (in_array($mercadopagoStatus, $paidStatuses)) {
            if ($invoice->canReceivePayments()) {
                $paymentAmount = $amount ?? $invoice->total;

                Log::info('Recording payment for invoice', [
                    'invoice_id' => $invoice->id,
                    'amount' => $paymentAmount,
                    'payment_id' => $paymentId,
                    'mercadopago_status' => $mercadopagoStatus
                ]);

                try {
                    $service = app(InvoiceService::class);

                    $service->recordPayment($invoice, [
                        'value' => $paymentAmount,
                        'paymentmethod' => 'mercadopago_link',
                        'paymentmode' => 'mercadopago',
                        'transactionid' => $paymentId,
                        'note' => "Pagamento Mercado Pago automático (status: {$mercadopagoStatus})"
                    ]);

                    Log::info('Payment recorded successfully', [
                        'invoice_id' => $invoice->id,
                        'payment_id' => $paymentId
                    ]);
                } catch (\Exception $e) {
                    Log::error('Failed to record payment', [
                        'invoice_id' => $invoice->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }
        } elseif (in_array($mercadopagoStatus, $failedStatuses)) {
            Log::warning('Payment rejected or cancelled', [
                'invoice_id' => $invoice->id,
                'payment_id' => $paymentId,
                'status' => $mercadopagoStatus
            ]);
        } elseif (in_array($mercadopagoStatus, $refundedStatuses)) {
            Log::warning('Payment refunded or charged back', [
                'invoice_id' => $invoice->id,
                'payment_id' => $paymentId,
                'status' => $mercadopagoStatus
            ]);
        }
    }
}
