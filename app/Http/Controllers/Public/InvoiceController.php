<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Invoice;
use App\Models\Asaas;
use App\Models\Setting;
use App\Models\PaymentMethodsConfig;
use App\Services\AsaasClient;
use App\Services\MercadopagoClient;
use Carbon\Carbon;

class InvoiceController extends Controller
{
    // Show public invoice page by hash
    public function show($hash)
    {
        $invoice = Invoice::where('hash', $hash)->with(['items','payments','company','lead','clientCompany','asaas','mercadopago','user','estimate','parentInvoice'])->firstOrFail();
        
        // For child invoices in parcelamento, inherit total_cycles from parent if not set
        if ($invoice->type === 'Parcelamento' && !$invoice->total_cycles && $invoice->parentInvoice) {
            $invoice->total_cycles = $invoice->parentInvoice->total_cycles;
        }
        
        // Add calculated status_label for partially paid invoices
        $paidValue = $invoice->payments ? $invoice->payments->sum('value') : 0;
        if ($invoice->status === 'pending' && $paidValue > 0.01 && $paidValue < $invoice->total) {
            $invoice->status_label = 'partial';
        } else {
            $invoice->status_label = $invoice->status;
        }

        // Determine which payment method to use
        $defaultPaymentMethod = Setting::getDefaultPaymentMethod();
        
        // Check if default payment method is active
        $defaultConfig = PaymentMethodsConfig::where('provider', $defaultPaymentMethod)
            ->where('is_active', true)
            ->first();
        
        // If default is not active, try the other method
        if (!$defaultConfig) {
            $alternativeMethod = $defaultPaymentMethod === 'mercadopago' ? 'asaas' : 'mercadopago';
            $defaultConfig = PaymentMethodsConfig::where('provider', $alternativeMethod)
                ->where('is_active', true)
                ->first();
            if ($defaultConfig) {
                $defaultPaymentMethod = $alternativeMethod;
            }
        }

        // Generate payment QR Code or link based on selected method
        $qrCode = null;
        $qrCodeImage = null;
        $qrCodeError = null;
        $paymentMethod = $defaultPaymentMethod;
        
        try {
            $pendingAmount = max(0, $invoice->total - $paidValue);
            
            if ($pendingAmount > 0) {
                if ($defaultPaymentMethod === 'asaas') {
                    // 1. CHECK IF QR CODE ALREADY EXISTS AND IS STILL VALID
                    $existingQrCode = $invoice->asaas()
                        ->where('status', 'pending')
                        ->where('link_expires_at', '>', now())
                        ->latest('created_at')
                        ->first();
                    
                    if ($existingQrCode && $existingQrCode->qrcode_image) {
                        // ✅ USE EXISTING QR CODE (don't generate new one)
                        $qrCode = $existingQrCode->qrcode_payload;
                        $qrCodeImage = 'data:image/png;base64,' . $existingQrCode->qrcode_image;
                        
                        \Log::info('✓ Using existing valid Asaas QR Code', [
                            'invoice_id' => $invoice->id,
                            'qrcode_id' => $existingQrCode->asaas_qrcode_id,
                            'expires_at' => $existingQrCode->link_expires_at,
                        ]);
                    } else {
                        // 2. GENERATE NEW QR CODE from Asaas
                        $pixKey = '30375461000100';
                        $expirationDate = Carbon::now()->addDays(7)->format('Y-m-d H:i:s');
                        
                        $client = new AsaasClient();
                        $result = $client->generateStaticQrCodeWithExpiration($pendingAmount, $pixKey, $expirationDate);
                        
                        if ($result['success'] && !empty($result['data'])) {
                            $data = $result['data'];
                            // Asaas API returns 'payload' as the PIX string and 'encodedImage' as Base64 image
                            $qrCode = $data['payload'] ?? null;
                            // Convert Base64 to data URI for direct embedding in HTML
                            if (!empty($data['encodedImage'])) {
                                $qrCodeImage = 'data:image/png;base64,' . $data['encodedImage'];
                            }
                            
                            // ✅ SAVE QR CODE RECORD for webhook tracking
                            $qrCodeId = $data['id'] ?? null;
                            if ($qrCodeId) {
                                // Usa company_id ou lead_id (fallback quando company_id é nullable para lead-based invoices)
                                $organizationId = $invoice->company_id ?? $invoice->lead_id;
                                
                                Asaas::updateOrCreate(
                                    ['invoice_id' => $invoice->id, 'asaas_qrcode_id' => $qrCodeId],
                                    [
                                        'company_id' => $invoice->company_id,
                                        'lead_id' => $invoice->lead_id,
                                        'asaas_qrcode_id' => $qrCodeId,
                                        'external_reference' => $invoice->hash,
                                        'qrcode_payload' => $qrCode,
                                        'qrcode_image' => $data['encodedImage'] ?? null,
                                        'status' => 'pending',
                                        'payload' => $data,
                                        'link_expires_at' => Carbon::parse($expirationDate),
                                    ]
                                );
                                
                                \Log::info('✓ Generated NEW Asaas QR Code', [
                                    'invoice_id' => $invoice->id,
                                    'qrcode_id' => $qrCodeId,
                                    'amount' => $pendingAmount,
                                ]);
                            }
                        } else {
                            // Asaas API error - try to fallback to Mercado Pago
                            $asaasError = $result['error'] ?? 'Erro desconhecido ao gerar QR Code';
                        
                        \Log::warning('Asaas API returned error, attempting fallback to Mercado Pago:', [
                            'invoice_id' => $invoice->id,
                            'amount' => $pendingAmount,
                            'status' => $result['status'] ?? null,
                            'error' => $asaasError,
                        ]);
                        
                        // Try fallback to Mercado Pago
                        $mercadopagoConfig = PaymentMethodsConfig::where('provider', 'mercadopago')
                            ->where('is_active', true)
                            ->first();
                        
                        if ($mercadopagoConfig) {
                            $client = new MercadopagoClient();
                            $description = 'Fatura #' . $invoice->hash;
                            $mpResult = $client->createPaymentLink($pendingAmount, $description, $invoice->hash);
                            
                            if ($mpResult['success'] && !empty($mpResult['data'])) {
                                $data = $mpResult['data'];
                                $paymentLink = $data['init_point'] ?? null;
                                
                                // Save Mercadopago record for tracking
                                $invoice->mercadopago()->updateOrCreate(
                                    ['invoice_id' => $invoice->id],
                                    [
                                        'company_id' => $invoice->company_id,
                                        'lead_id' => $invoice->lead_id,
                                        'preference_id' => $data['id'] ?? null,
                                        'payment_link' => $paymentLink,
                                        'external_reference' => $invoice->hash,
                                        'status' => 'pending',
                                        'payload' => $data,
                                        'link_expires_at' => Carbon::now()->addDays(7),
                                    ]
                                );
                                
                                if ($paymentLink) {
                                    $qrCodeImage = $paymentLink;
                                    $qrCodeError = null;
                                    $paymentMethod = 'mercadopago';
                                    
                                    \Log::info('Asaas failed, fallback to Mercado Pago successful', [
                                        'invoice_id' => $invoice->id,
                                        'amount' => $pendingAmount,
                                        'preference_id' => $data['id'] ?? null,
                                    ]);
                                } else {
                                    $qrCodeError = 'Asaas fora de serviço. Mercado Pago: Não foi possível gerar link de pagamento.';
                                }
                            } else {
                                $mpError = $mpResult['error'] ?? 'Erro desconhecido';
                                $qrCodeError = 'Asaas fora de serviço. Mercado Pago também indisponível: ' . $mpError;
                                
                                \Log::error('Both Asaas and Mercado Pago failed for QR Code:', [
                                    'invoice_id' => $invoice->id,
                                    'asaas_error' => $asaasError,
                                    'mercadopago_error' => $mpError,
                                ]);
                            }
                        } else {
                            // Provide user-friendly error based on status code
                            if ($result['status'] === 404) {
                                $qrCodeError = '⚠️ Chave Asaas pode estar inválida ou expirada. Verifique as configurações de pagamento.';
                            } elseif ($result['status'] === 401) {
                                $qrCodeError = '❌ Sem autorização. Verifique sua chave de API Asaas.';
                            } elseif ($result['status'] >= 500) {
                                $qrCodeError = '⚕️ Servidor Asaas indisponível. Tente novamente em alguns minutos.';
                            } else {
                                $qrCodeError = 'Erro ao gerar QR Code: ' . $asaasError;
                            }
                        }
                    }
                    }
                } else if ($defaultPaymentMethod === 'mercadopago') {
                    // Use PIX Transparente (Direct Payments API - Checkout Transparente)
                    $client = new MercadopagoClient();
                    $description = 'Fatura #' . $invoice->hash;
                    
                    // Get payer email from related records
                    $payerEmail = 'customer@example.com';
                    if ($invoice->company && $invoice->company->user && $invoice->company->user->email) {
                        $payerEmail = $invoice->company->user->email;
                    } elseif ($invoice->lead && $invoice->lead->email) {
                        $payerEmail = $invoice->lead->email;
                    }
                    
                    // Create PIX transparente (with QR Code)
                    $result = $client->createPixOrder([
                        'amount' => $pendingAmount,
                        'description' => $description,
                        'external_reference' => $invoice->hash,
                        'payer_email' => $payerEmail,
                    ]);
                    
                    if ($result['success'] && !empty($result['data'])) {
                        $data = $result['data'];
                        $qrCodeBase64 = $data['qr_code_base64'] ?? null;
                        
                        // Save Mercadopago PIX record for tracking (for webhook lookup)
                        $invoice->mercadopago()->updateOrCreate(
                            ['invoice_id' => $invoice->id],
                            [
                                'company_id' => $invoice->company_id,
                                'lead_id' => $invoice->lead_id,
                                'payment_id' => $data['payment_id'] ?? null,
                                'order_id' => $data['order_id'] ?? null,
                                'external_reference' => $invoice->hash,
                                'qr_code' => $data['copy_paste_code'] ?? null,
                                'qr_code_url' => $qrCodeBase64,
                                'status' => 'pending',
                                'payload' => $data,
                                'link_expires_at' => $data['expires_at'] ? Carbon::parse($data['expires_at']) : Carbon::now()->addHours(1),
                            ]
                        );
                        
                        if ($qrCodeBase64) {
                            // Convert to data URI for embedding
                            $qrCodeImage = 'data:image/png;base64,' . $qrCodeBase64;
                            $qrCodeError = null;
                            
                            \Log::info('✓ Mercado Pago: PIX transparente QR Code created successfully', [
                                'invoice_id' => $invoice->id,
                                'amount' => $pendingAmount,
                                'payment_id' => $data['payment_id'] ?? null,
                            ]);
                        } else {
                            $qrCodeError = 'Mercado Pago: Não foi possível gerar QR Code PIX - qr_code_base64 não retornado';
                        }
                    } else {
                        $errorDetail = $result['error'] ?? 'Erro desconhecido';
                        
                        // Provide better user messages for specific errors
                        if (strpos($errorDetail, 'UNAUTHORIZED') !== false || strpos($errorDetail, '403') !== false) {
                            $qrCodeError = 'Erro ao gerar link de pagamento: Mercado Pago retornou erro de autenticação. Por favor, contacte o administrador do sistema para verificar as configurações de integração.';
                        } elseif (strpos($errorDetail, 'credenciais') !== false) {
                            $qrCodeError = 'Erro ao gerar link de pagamento: Credenciais do Mercado Pago não estão configuradas corretamente. Por favor, contacte o administrador.';
                        } else {
                            $qrCodeError = 'Mercado Pago: ' . $errorDetail;
                        }
                        
                        \Log::error('Mercado Pago: Payment link generation failed', [
                            'invoice_id' => $invoice->id,
                            'amount' => $pendingAmount,
                            'error' => $result['error'] ?? 'Unknown error',
                            'data' => $result['data'] ?? [],
                        ]);
                    }
                }
            }
        } catch (\Exception $e) {
            // Log error but don't fail the page
            $qrCodeError = 'Erro ao gerar link de pagamento: ' . $e->getMessage();
            \Log::warning('Failed to generate payment link for invoice ' . $invoice->id, [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
        
        return Inertia::render('public/InvoicePay', [
            'invoice' => $invoice,
            'qrCode' => $qrCode,
            'qrCodeImage' => $qrCodeImage,
            'qrCodeError' => $qrCodeError,
        ]);
    }

    /**
     * Get invoice status for polling (lightweight, fast response)
     * Used by frontend to check if payment has been received
     */
    public function getStatus(Invoice $invoice)
    {
        // Calculate paid amount
        $paidAmount = $invoice->payments ? $invoice->payments->sum('value') : 0;
        
        // Determine status
        $status = $invoice->status;
        $isPaid = strtolower($status) === 'paid' || strtolower($status) === 'pago';
        
        // Return minimal payload for fast polling
        return response()->json([
            'success' => true,
            'status' => $status,
            'is_paid' => $isPaid,
            'total' => $invoice->total,
            'paid_amount' => $paidAmount,
            'balance_amount' => max(0, $invoice->total - $paidAmount),
        ]);
    }
}