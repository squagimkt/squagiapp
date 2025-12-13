<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Invoice;
use App\Models\Asaas;
use App\Services\AsaasClient;
use Carbon\Carbon;

class InvoiceController extends Controller
{
    // Show public invoice page by hash
    public function show($hash)
    {
        $invoice = Invoice::where('hash', $hash)->with(['items','payments','company','clientCompany','asaas'])->firstOrFail();
        
        // Add calculated status_label for partially paid invoices
        $paidValue = $invoice->payments ? $invoice->payments->sum('value') : 0;
        if ($invoice->status === 'pending' && $paidValue > 0.01 && $paidValue < $invoice->total) {
            $invoice->status_label = 'partial';
        } else {
            $invoice->status_label = $invoice->status;
        }

        // Generate static QR Code from Asaas (using receiver company info, not payer)
        $qrCode = null;
        $qrCodeUrl = null;
        try {
            $receiverCompany = $invoice->company; // Company that will RECEIVE the payment
            if ($receiverCompany) {
                $document = preg_replace('/[^0-9]/', '', $receiverCompany->document ?? '');
                $pendingAmount = max(0, $invoice->total - $paidValue);
                
                if ($document && $pendingAmount > 0) {
                    $client = new AsaasClient();
                    $result = $client->generateStaticQrCode($pendingAmount, $document);
                    
                    if (!empty($result['data'])) {
                        $data = $result['data'];
                        // Asaas API returns 'qrCode' as the PIX payload and 'url' as the image URL
                        $qrCode = $data['qrCode'] ?? $data['payload'] ?? null;
                        $qrCodeUrl = $data['url'] ?? $data['imageUrl'] ?? null;
                    }
                }
            }
        } catch (\Exception $e) {
            // Log error but don't fail the page
            \Log::warning('Failed to generate Asaas QR Code for invoice ' . $invoice->id, ['error' => $e->getMessage()]);
        }
        
        return Inertia::render('public/InvoicePay', [
            'invoice' => $invoice,
            'qrCode' => $qrCode,
            'qrCodeUrl' => $qrCodeUrl,
        ]);
    }

    // Endpoint to start a payment (stub)
    public function pay(Request $request, $hash)
    {
        $invoice = Invoice::where('hash', $hash)->with(['company', 'clientCompany', 'asaas'])->firstOrFail();

        if (!$invoice->canReceivePayments()) {
            return response()->json([
                'success' => false,
                'message' => 'Esta fatura não pode receber pagamentos.'
            ], 422);
        }

        // Check if we have a valid existing Asaas link
        $existingAsaas = $invoice->asaas;
        if ($existingAsaas 
            && !empty($existingAsaas->asaas_invoice_url) 
            && (empty($existingAsaas->link_expires_at) || Carbon::parse($existingAsaas->link_expires_at)->isFuture())
            && !in_array($existingAsaas->status, ['CANCELLED', 'RECEIVED', 'CONFIRMED', 'CREDITED'])) {
            return response()->json([
                'success' => true,
                'link' => $existingAsaas->asaas_invoice_url,
                'payment_id' => $existingAsaas->asaas_payment_id,
                'status' => $existingAsaas->status,
            ]);
        }

        $client = new AsaasClient();

        // Use clientCompany (the company that will PAY), not company (the issuing company)
        // Fallback to company for legacy invoices that don't have user_company_id set
        $payerCompany = $invoice->clientCompany ?? $invoice->company;

        // Determine Asaas customer id (persist on company if created)
        $customerId = $payerCompany?->asaas_customer_id;
        $email = $payerCompany?->email;
        $name = $payerCompany?->name ?? ('Cliente Fatura #' . $invoice->id);
        $document = $payerCompany?->document;
        $phone = $payerCompany?->phone;

        // Se existe customerId salvo, validar se ainda existe no Asaas
        if ($customerId) {
            $check = $client->getCustomerById($customerId);
            if (empty($check['success']) || (!empty($check['data']) && (!empty($check['data']['deleted']) || !empty($check['data']['error']))) || ($check['status'] === 404)) {
                // Cliente não existe mais no Asaas, limpar e refazer fluxo
                if ($payerCompany) {
                    $payerCompany->asaas_customer_id = null;
                    $payerCompany->save();
                }
                $customerId = null;
            }
        }

        // Validar documento obrigatório
        if (!$document) {
            return response()->json([
                'success' => false,
                'message' => 'CPF/CNPJ é obrigatório para pagamento.',
            ], 422);
        }

        // Normalizar documento (remover pontuação)
        $document = preg_replace('/[^0-9]/', '', $document);
        if (strlen($document) !== 11 && strlen($document) !== 14) {
            return response()->json([
                'success' => false,
                'message' => 'CPF/CNPJ inválido. Deve ter 11 ou 14 dígitos.',
            ], 422);
        }

        // capture intermediate results for debugging (returned only in local/debug)
        $searchByDocResult = null;
        $searchByEmailResult = null;
        $createdResult = null;

        // 1. Tentar encontrar por ID já salvo
        if (!$customerId) {
            // 2. Tentar encontrar por CPF/CNPJ
            $searchByDoc = $client->findCustomerByDocument($document);
            $searchByDocResult = $searchByDoc;
            if (!empty($searchByDoc['success']) && !empty($searchByDoc['data']['data'][0]['id'])) {
                $customerId = $searchByDoc['data']['data'][0]['id'];
            }

            // 3. Tentar encontrar por email (se não achou por documento)
            if (!$customerId && $email) {
                $searchByEmail = $client->findCustomerByEmail($email);
                $searchByEmailResult = $searchByEmail;
                if (!empty($searchByEmail['success']) && !empty($searchByEmail['data']['data'][0]['id'])) {
                    $customerId = $searchByEmail['data']['data'][0]['id'];
                }
            }

            // 4. Se não encontrou, criar novo cliente
            if (!$customerId) {
                $created = $client->createCustomer([
                    'name' => $name,
                    'email' => $email ?? ('cliente+' . $invoice->id . '@example.com'),
                    'document' => $document, // CPF/CNPJ já normalizado
                    'phone' => $phone,
                    // Adicionar campos de endereço se disponíveis
                    'city' => $payerCompany?->city,
                    'state' => $payerCompany?->state,
                    'country' => $payerCompany?->country ?? 'Brasil',
                ]);
                $createdResult = $created;
                if (!empty($created['success']) && !empty($created['data']['id'])) {
                    $customerId = $created['data']['id'];
                }
            }

            // 5. Se encontrou ou criou, salvar ID na company
            if ($payerCompany && $customerId) {
                $payerCompany->asaas_customer_id = $customerId;
                $payerCompany->save();
            }
        }

        // If we found an existing customer, ensure its data matches our company and update if necessary
        $apiCustomer = null;
        if (!empty($searchByDocResult['success']) && !empty($searchByDocResult['data']['data'][0])) {
            $apiCustomer = $searchByDocResult['data']['data'][0];
        } elseif (!empty($searchByEmailResult['success']) && !empty($searchByEmailResult['data']['data'][0])) {
            $apiCustomer = $searchByEmailResult['data']['data'][0];
        } elseif (!empty($createdResult['success']) && !empty($createdResult['data'])) {
            $apiCustomer = $createdResult['data'];
        }

        if ($apiCustomer && $payerCompany) {
            $company = $payerCompany;
            $syncPayload = [
                'name' => $company->name,
                'email' => $company->email,
                'document' => $company->document,
                'mobilePhone' => $company->phone,
                'city' => $company->city,
                'state' => $company->state,
                'country' => $company->country ?? 'Brasil',
                // include an external reference so we can identify records later
                'externalReference' => 'company:' . $company->id,
            ];

            // Compare key fields and update if differ
            $needsUpdate = false;
            if (($apiCustomer['name'] ?? null) !== $syncPayload['name']) $needsUpdate = true;
            if (($apiCustomer['email'] ?? null) !== $syncPayload['email']) $needsUpdate = true;
            if (($apiCustomer['cpfCnpj'] ?? null) !== preg_replace('/[^0-9]/', '', $syncPayload['document'])) $needsUpdate = true;
            if (!empty($apiCustomer['mobilePhone']) && !empty($syncPayload['mobilePhone'])) {
                if (preg_replace('/[^0-9]/', '', $apiCustomer['mobilePhone']) !== preg_replace('/[^0-9]/', '', $syncPayload['mobilePhone'])) $needsUpdate = true;
            }

            if ($needsUpdate) {
                $updated = $client->updateCustomer($customerId, $syncPayload);
                $createdResult = $createdResult ?? [];
                $createdResult['updated'] = $updated;
                // if update returned a different id or data, refresh customerId
                if (!empty($updated['success']) && !empty($updated['data']['id'])) {
                    $customerId = $updated['data']['id'];
                    if ($payerCompany) {
                        $payerCompany->asaas_customer_id = $customerId;
                        $payerCompany->save();
                    }
                }
            }
        }

        if (!$customerId) {
            return response()->json(['success' => false, 'message' => 'Não foi possível identificar o cliente no Asaas.'], 422);
        }

        $value = (float) ($invoice->total ?? 0);
        $description = 'Fatura #' . $invoice->id;
        $dueDate = $invoice->duedate ? Carbon::parse($invoice->duedate)->format('Y-m-d') : null;

        $api = $client->createPaymentLink($customerId, $value, $description, $dueDate);
        if (empty($api['success'])) {
            $payload = [
                'success' => false,
                'message' => 'Falha ao criar link de pagamento Asaas',
                'error' => $api['error'] ?? $api['status'] ?? 'unknown',
            ];
            // Include debug helpers only when local or app.debug enabled
            if (app()->environment('local') || config('app.debug')) {
                $payload['debug'] = [
                    'company_data' => [
                        'document' => $document,
                        'email' => $email,
                        'name' => $name,
                        'phone' => $phone,
                        'city' => $payerCompany?->city,
                        'state' => $payerCompany?->state,
                        'country' => $payerCompany?->country,
                    ],
                    'search_by_doc' => $searchByDocResult,
                    'search_by_email' => $searchByEmailResult,
                    'created' => $createdResult,
                    'api' => $api,
                ];
            }
            return response()->json($payload, 500);
        }

        $paymentData = $api['data'];
        $paymentId = $paymentData['id'] ?? null;
        $invoiceUrl = $paymentData['invoiceUrl'] ?? null;
        $status = $paymentData['status'] ?? null;

        // Persist fields in Asaas table
        $asaasRecord = Asaas::updateOrCreate(
            ['invoice_id' => $invoice->id],
            [
                'company_id' => $invoice->company_id,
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
}
