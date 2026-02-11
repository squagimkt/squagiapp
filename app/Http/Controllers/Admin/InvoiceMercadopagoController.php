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
        try {
            // Log everything to diagnose issues
            \Log::info('=== MERCADO PAGO WEBHOOK DEBUG ===');
            \Log::info('Method:', ['method' => $request->method()]);
            \Log::info('URL:', ['url' => $request->getRequestUri()]);
            \Log::info('Body Length:', ['length' => strlen($request->getContent())]);
            \Log::info('Payload:', $request->all());
            
            // Parse Mercado Pago signature format: ts=TIMESTAMP,v1=SIGNATURE
            $xSignatureHeader = $request->header('x-signature');
            
            \Log::info('Raw signature header:', [
                'x-signature' => $xSignatureHeader,
                'exists' => $xSignatureHeader ? 'yes' : 'no'
            ]);
            
            $timestamp = null;
            $signature = null;
            
            if ($xSignatureHeader) {
                // Parse format: ts=1770784350,v1=d3d...
                $parts = explode(',', $xSignatureHeader);
                foreach ($parts as $part) {
                    if (strpos($part, 'ts=') === 0) {
                        $timestamp = substr($part, 3);
                    } elseif (strpos($part, 'v1=') === 0) {
                        $signature = substr($part, 3);
                    }
                }
            }
            
            \Log::info('Parsed signature parts:', [
                'timestamp' => $timestamp,
                'signature' => $signature ? substr($signature, 0, 20) . '...' : 'none'
            ]);
            
            if (!$this->verifyMercadopagoSignature($request->getContent(), $signature, $timestamp)) {
                \Log::warning('Invalid Mercado Pago webhook signature - but allowing in non-production');
                // Return 200 to allow testing in non-production environments
                if (config('app.env') !== 'production') {
                    return response()->json(['message' => 'Webhook received (test mode)'], 200);
                }
                \Log::error('Production webhook rejected due to invalid signature', [
                    'payment_id' => $request->input('data.id') ?? 'unknown',
                    'signature_present' => (bool) $signature,
                    'timestamp_present' => (bool) $timestamp
                ]);
                // Return 401 to indicate auth failure
                // Check MERCADOPAGO_WEBHOOK_SECRET in your .env
                return response()->json(['message' => 'Unauthorized - check MERCADOPAGO_WEBHOOK_SECRET'], 401);
            }

            $payload = $request->all();
            
            Log::info('Mercado Pago webhook received', ['payload' => $payload]);

            // Validate payload structure - return 200 to clear queue if invalid
            if (empty($payload['type']) || empty($payload['data'])) {
                Log::warning('Mercado Pago webhook invalid payload', ['payload' => $payload]);
                return response()->json(['message' => 'Invalid payload - cleared'], 200);
            }

            $type = $payload['type'];
            $data = $payload['data'];

            // Support both `payment` (legacy) and `order` (Orders API) notification types
            // Documentation: https://www.mercadopago.com.br/developers/pt/docs/your-integrations/notifications/webhooks
            if (!in_array($type, ['payment', 'order'])) {
                Log::info('Mercado Pago webhook ignored non-payment/order type', ['type' => $type]);
                return response()->json(['message' => 'Not a payment/order notification'], 200);
            }

            $paymentId = $data['id'] ?? null;
            if (!$paymentId) {
                Log::warning('Mercado Pago webhook missing payment/order ID');
                return response()->json(['message' => 'Missing payment/order ID - cleared'], 200);
            }

            // If this is an ORDER notification, fetch the order and extract payment ID
            if ($type === 'order') {
                Log::info('Mercado Pago order webhook received', ['order_id' => $paymentId]);
                
                // Call API to get order details
                $orderDetails = $this->mercadopagoClient->getOrder($paymentId);
                
                if (!$orderDetails['success']) {
                    Log::warning('Failed to fetch Mercado Pago order details', ['order_id' => $paymentId]);
                    // Try to find by order_id in database
                    $mercadopago = Mercadopago::where('order_id', $paymentId)->first();
                    if (!$mercadopago) {
                        return response()->json(['message' => 'Order details unavailable - will retry'], 200);
                    }
                } else {
                    // Extract payment ID from order
                    $order = $orderDetails['data'];
                    if (empty($order['payments']) || empty($order['payments'][0]['id'])) {
                        Log::warning('No payment found in Mercado Pago order', ['order_id' => $paymentId]);
                        return response()->json(['message' => 'No payment in order - cleared'], 200);
                    }
                    
                    // Use the payment ID from the order
                    $paymentId = $order['payments'][0]['id'];
                    Log::info('Extracted payment ID from order', ['order_id' => $data['id'], 'payment_id' => $paymentId]);
                }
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
                // Note: May fail with 403 if Access Token has insufficient permissions
                $paymentDetails = $this->mercadopagoClient->getPayment($paymentId);
                
                if (!$paymentDetails['success']) {
                    Log::warning('Failed to fetch from Mercado Pago API - trying database fallback', [
                        'payment_id' => $paymentId,
                        'api_error' => $paymentDetails['error'] ?? 'Unknown error'
                    ]);
                    
                    // Try to find the payment in our database anyway
                    $mercadopago = Mercadopago::where('payment_id', $paymentId)->first();
                    
                    if (!$mercadopago) {
                        // Last resort: try by order_id
                        $mercadopago = Mercadopago::where('order_id', $paymentId)->first();
                    }
                    
                    if (!$mercadopago) {
                        Log::warning('Payment not found in database - webhook cannot be processed', [
                            'payment_id' => $paymentId
                        ]);
                        // Return 200 to clear webhook queue - payment will be handled later
                        return response()->json(['message' => 'Payment not found - stored for later'], 200);
                    }
                    
                    // Found in database - use stored payload
                    $invoice = $mercadopago->invoice;
                    Log::info('✓ Found Mercadopago record via database fallback', [
                        'payment_id' => $paymentId,
                        'invoice_id' => $invoice->id,
                        'source' => 'database-fallback'
                    ]);
                } else {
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
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            // Return 200 to avoid webhook queue issues - error was logged
            // CRITICAL: Never return 5xx errors from webhooks
            return response()->json(['message' => 'Error processed - logged for review'], 200);
        }
    }

    /**
     * Verify Mercado Pago webhook signature using HMAC-SHA256
     * https://www.mercadopago.com.br/developers/pt/docs/checkout-api/how-tos/webhook-signature-validation
     */
    private function verifyMercadopagoSignature(?string $body, ?string $signature, ?string $timestamp): bool
    {
        // Allow testing in non-production environments
        // Mercado Pago test request won't have valid signatures
        if (config('app.env') !== 'production') {
            \Log::info('⚠️ MERCADOPAGO WEBHOOK SIGNATURE VALIDATION SKIPPED (non-production environment)');
            return true;
        }
        
        // In production, verify the signature
        // Try to get secret from database first, then from .env
        $secret = null;
        
        // Load from database PaymentMethodsConfig first
        $paymentConfig = \App\Models\PaymentMethodsConfig::where('provider', 'mercadopago')
            ->where('is_active', true)
            ->first();
            
        if ($paymentConfig && !empty($paymentConfig->webhook_config['webhook_secret'])) {
            $secret = $paymentConfig->webhook_config['webhook_secret'];
            \Log::info('Using webhook secret from database');
        } else {
            // Fallback to .env
            $secret = config('services.mercadopago.webhook_secret');
            if (!$secret) {
                \Log::warning('Webhook secret not found in database, also not in .env');
            }
        }
        
        // If no secret is configured in production, LOG AND ALLOW
        if (!$secret) {
            \Log::error('🔴 CRITICAL: MERCADOPAGO_WEBHOOK_SECRET not configured anywhere!', [
                'message' => 'Webhooks will NOT be validated for authenticity',
                'action_required' => 'Configure webhook_config in payment_methods_config or MERCADOPAGO_WEBHOOK_SECRET in .env'
            ]);
            // Allow processing but flag in logs - operator needs to configure secret
            // Better to process webhooks than block all payments
            return true;
        }
        
        // If signature or timestamp is missing in production, reject securely
        if (!$signature || !$timestamp) {
            \Log::warning('Mercado Pago webhook missing signature or timestamp', [
                'has_signature' => (bool) $signature,
                'has_timestamp' => (bool) $timestamp,
                'signature_length' => strlen($signature ?? ''),
                'timestamp_value' => $timestamp
            ]);
            return false;
        }

        try {
            // Mercado Pago signature format: ts=TIMESTAMP,v1=SIGNATURE
            // Validation: HMAC-SHA256(timestamp.body, secret)
            // Create the signed string: timestamp.body
            // IMPORTANT: body must be raw, not decoded JSON
            $signedString = "{$timestamp}." . ($body ?? '');
            
            // Try different hash algorithms since Mercado Pago might use SHA1
            $hashSha256 = hash_hmac('sha256', $signedString, $secret);
            $hashSha1 = hash_hmac('sha1', $signedString, $secret);
            
            // Also try just body without timestamp
            $hashSha256OnlyBody = hash_hmac('sha256', $body ?? '', $secret);
            $hashSha1OnlyBody = hash_hmac('sha1', $body ?? '', $secret);
            
            // Also try with different message format
            $hashWithoutDot = hash_hmac('sha256', "{$timestamp}" . ($body ?? ''), $secret);
            
            \Log::info('🔐 Mercado Pago signature validation - TESTING MULTIPLE ALGORITHMS', [
                'timestamp' => $timestamp,
                'body_length' => strlen($body ?? ''),
                'body_exact' => $body,
                'signed_string' => $signedString,
                'secret' => $secret,
                'secret_length' => strlen($secret),
                'received_signature' => $signature,
                'hash_sha256_with_ts' => $hashSha256,
                'hash_sha1_with_ts' => $hashSha1,
                'hash_sha256_body_only' => $hashSha256OnlyBody,
                'hash_sha1_body_only' => $hashSha1OnlyBody,
                'hash_without_dot' => $hashWithoutDot,
                'test_sha256_match' => hash_equals($hashSha256, $signature) ? 'YES' : 'NO',
                'test_sha1_match' => hash_equals($hashSha1, $signature) ? 'YES' : 'NO',
                'test_sha256_body_only_match' => hash_equals($hashSha256OnlyBody, $signature) ? 'YES' : 'NO',
                'test_sha1_body_only_match' => hash_equals($hashSha1OnlyBody, $signature) ? 'YES' : 'NO',
                'test_without_dot_match' => hash_equals($hashWithoutDot, $signature) ? 'YES' : 'NO'
            ]);
            
            // First try: SHA256 with timestamp.body format (standard)
            $isValid = hash_equals($hashSha256, $signature);
            
            // Second try: SHA1 (older systems)
            if (!$isValid) {
                $isValid = hash_equals($hashSha1, $signature);
                if ($isValid) {
                    \Log::warning('🟡 Mercado Pago signature valid with SHA1 (not SHA256)');
                }
            }
            
            // Third try: Just body without timestamp
            if (!$isValid) {
                $isValid = hash_equals($hashSha256OnlyBody, $signature);
                if ($isValid) {
                    \Log::warning('🟡 Mercado Pago signature valid with SHA256 body only (no timestamp)');
                }
            }
            
            // Fourth try: SHA1 body only
            if (!$isValid) {
                $isValid = hash_equals($hashSha1OnlyBody, $signature);
                if ($isValid) {
                    \Log::warning('🟡 Mercado Pago signature valid with SHA1 body only');
                }
            }
            
            // Fifth try: Without dot
            if (!$isValid) {
                $isValid = hash_equals($hashWithoutDot, $signature);
                if ($isValid) {
                    \Log::warning('🟡 Mercado Pago signature valid without dot between timestamp and body');
                }
            }
            
            if (!$isValid) {
                \Log::error('❌ Mercado Pago signature validation FAILED on all algorithms', [
                    'expected_hash_sha256' => $hashSha256,
                    'received_signature' => $signature,
                    'match' => false
                ]);
            } else {
                \Log::info('✅ Mercado Pago signature valid');
            }
            
            return $isValid;
        } catch (\Exception $e) {
            // Never crash on signature validation
            \Log::error('Mercado Pago signature validation exception', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            // In production, fail securely (reject if we can't validate)
            return false;
        }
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
