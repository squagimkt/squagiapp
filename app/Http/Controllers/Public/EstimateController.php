<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Estimate;
use Illuminate\Support\Facades\DB;

class EstimateController extends Controller
{
    // Show public estimate page by hash
    public function show($hash)
    {
        $estimate = Estimate::where('hash', $hash)->with(['estimateItems', 'company', 'lead', 'invoice', 'user'])->firstOrFail();
        
        // Log para debug
        \Log::info('EstimatePay - Showing estimate', [
            'estimate_id' => $estimate->id,
            'estimate_hash' => $estimate->hash,
            'has_lead' => $estimate->lead ? true : false,
            'lead_data' => $estimate->lead ? [
                'first_name' => $estimate->lead->first_name,
                'last_name' => $estimate->lead->last_name,
                'email' => $estimate->lead->email,
                'phone' => $estimate->lead->phone,
                'company_name' => $estimate->lead->company_name,
                'company_document' => $estimate->lead->company_document,
                'company_email' => $estimate->lead->company_email,
                'company_phone' => $estimate->lead->company_phone,
                'company_niche' => $estimate->lead->company_niche,
                'company_country' => $estimate->lead->company_country,
                'company_state' => $estimate->lead->company_state,
                'company_city' => $estimate->lead->company_city,
            ] : null,
        ]);
        
        return Inertia::render('public/EstimatePay', ['estimate' => $estimate]);
    }

    // Public accept: return popup data for lead to fill in user+company info
    public function accept(Request $request, $hash)
    {
        $estimate = Estimate::where('hash', $hash)->with(['estimateItems', 'company', 'lead', 'user'])->firstOrFail();

        // If already converted, return existing invoice info
        if ($estimate->invoice_id) {
            $invoice = \App\Models\Invoice::find($estimate->invoice_id);
            if ($request->wantsJson() || $request->isJson()) {
                return response()->json(['success' => true, 'invoice_id' => $invoice->id, 'invoice_hash' => $invoice->hash]);
            }
            return redirect("/invoices/{$invoice->hash}/pay");
        }

        // ✅ NOVO: Se é uma EMPRESA (company_id preenchido), gera fatura automaticamente
        // Não mostra formulário, vai direto para gerar fatura
        if ($estimate->company_id && !$estimate->lead_id) {
            // É uma empresa - gera fatura automaticamente
            try {
                $invoice = $this->generateInvoiceFromEstimate($estimate);
                if ($request->wantsJson() || $request->isJson()) {
                    return response()->json(['success' => true, 'invoice_id' => $invoice->id, 'invoice_hash' => $invoice->hash]);
                }
                return redirect("/invoices/{$invoice->hash}/pay");
            } catch (\Exception $e) {
                if ($request->wantsJson() || $request->isJson()) {
                    return response()->json(['success' => false, 'message' => 'Erro ao gerar fatura'], 500);
                }
                return redirect("/estimates/{$hash}")->with('error', 'Erro ao gerar fatura');
            }
        }

        // Parse lead name into first_name and last_name
        $firstName = $estimate->lead?->first_name ?? '';
        $lastName = $estimate->lead?->last_name ?? '';
        
        // If last_name is empty and first_name has multiple words, split them
        if (!$lastName && $firstName) {
            $names = explode(' ', trim($firstName), 2);
            $firstName = $names[0] ?? '';
            $lastName = $names[1] ?? '';
        }

        // Return popup data for filling in user+company info (for leads)
        if ($request->wantsJson() || $request->isJson()) {
            return response()->json([
                'success' => true,
                'action' => 'show_popup',
                'estimate' => [
                    'id' => $estimate->id,
                    'hash' => $estimate->hash,
                    'total' => $estimate->total,
                    'company_name' => $estimate->company?->name,
                    'lead' => $estimate->lead ? [
                        'id' => $estimate->lead->id,
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'email' => $estimate->lead->email,
                        'phone' => $estimate->lead->phone,
                        'company_name' => $estimate->lead->company_name,
                        'company_document' => $estimate->lead->company_document,
                        'company_email' => $estimate->lead->company_email,
                        'company_phone' => $estimate->lead->company_phone,
                        'company_website' => $estimate->lead->company_website,
                        'company_niche' => $estimate->lead->company_niche,
                        'company_country' => $estimate->lead->company_country,
                        'company_state' => $estimate->lead->company_state,
                        'company_city' => $estimate->lead->company_city,
                    ] : null,
                ],
            ]);
        }

        // Fallback for non-JSON
        return response()->json(['success' => true, 'action' => 'show_popup']);
    }

    // Accept estimate with user+company data
    public function acceptWithData(\App\Http\Requests\AcceptEstimateWithDataRequest $request)
    {
        // Log all request data for debugging
        \Log::info('AcceptWithData Request', [
            'all_data' => $request->all(),
            'estimate_hash' => $request->estimate_hash,
        ]);

        // ✅ VALIDAÇÃO RIGOROSA: Verificar se todos os campos obrigatórios estão realmente preenchidos
        // Campos obrigatórios do formulário que o lead deve completar
        $requiredFields = [
            'first_name' => 'Primeiro nome',
            'email' => 'Email',
            'company_name' => 'Nome da empresa',
            'company_document' => 'CNPJ/CPF da empresa',
            'company_state' => 'Estado da empresa',
            'company_city' => 'Cidade da empresa',
        ];

        $emptyFields = [];
        foreach ($requiredFields as $field => $label) {
            $value = trim($request->input($field, ''));
            if (empty($value)) {
                $emptyFields[] = $label;
            }
        }

        // Se há campos vazios, rejeitar a solicitação
        if (!empty($emptyFields)) {
            $fieldList = implode(', ', $emptyFields);
            return response()->json([
                'success' => false,
                'error' => 'Os seguintes campos obrigatórios não foram preenchidos: ' . $fieldList . '.',
                'message' => 'Os seguintes campos obrigatórios não foram preenchidos: ' . $fieldList . '.',
                'missing_fields' => $emptyFields,
            ], 422);
        }

        $estimate = Estimate::where('hash', $request->estimate_hash)->with(['estimateItems', 'lead', 'user'])->firstOrFail();

        // If already has invoice, return it
        if ($estimate->invoice_id) {
            $invoice = \App\Models\Invoice::find($estimate->invoice_id);
            return response()->json(['success' => true, 'invoice_hash' => $invoice->hash]);
        }

        try {
            // Validate company doesn't already exist with same document, email, or phone
            $existingCompany = \App\Models\Company::where(function ($query) use ($request) {
                $query->where('document', $request->company_document)
                      ->orWhere('email', $request->company_email)
                      ->orWhere('phone', $request->company_phone);
            })->first();

            if ($existingCompany) {
                // Determine which fields caused the conflict
                $conflicts = [];
                $fieldsInConflict = [];
                
                if ($existingCompany->document === $request->company_document) {
                    $conflicts[] = [
                        'field' => 'company_document',
                        'label' => 'CPF/CNPJ'
                    ];
                    $fieldsInConflict[] = 'CPF/CNPJ';
                }
                if ($existingCompany->email === $request->company_email) {
                    $conflicts[] = [
                        'field' => 'company_email',
                        'label' => 'Email'
                    ];
                    $fieldsInConflict[] = 'Email';
                }
                if ($existingCompany->phone === $request->company_phone) {
                    $conflicts[] = [
                        'field' => 'company_phone',
                        'label' => 'Telefone'
                    ];
                    $fieldsInConflict[] = 'Telefone';
                }

                // Build user-friendly message
                $fieldList = implode(', ', $fieldsInConflict);
                $errorMessage = 'Já existe uma empresa com estes dados: ' . $fieldList . '.';

                return response()->json([
                    'success' => false,
                    'error' => $errorMessage,
                    'message' => $errorMessage,
                    'conflicts' => $conflicts,
                    'matches' => $conflicts
                ], 422);
            }

            // Ensure proper name parsing: first_name can be combined, split if needed
            $firstName = trim($request->first_name);
            $lastName = trim($request->last_name ?? '');
            
            // If last_name is empty and first_name has multiple words, split them
            if (!$lastName && $firstName) {
                $names = explode(' ', $firstName, 2);
                $firstName = trim($names[0] ?? '');
                $lastName = trim($names[1] ?? '');
            }

            // Update lead with all the provided data
            $leadData = [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $request->email,
                'phone' => $request->phone,
                'company_name' => $request->company_name,
                'company_document' => $request->company_document,
                'company_email' => $request->company_email,
                'company_phone' => $request->company_phone,
                'company_niche' => $request->company_niche,
                'company_country' => 'Brazil', // Fixado para Brasil
                'company_state' => $request->company_state,
                'company_city' => $request->company_city,
                'full_data_filled' => true,
                'accepted_at' => now(),
            ];

            $estimate->lead->update($leadData);

            // Update estimate status to accepted
            $estimate->update(['status' => 'accepted']);

            // Create invoice from estimate
            $invoice = $this->createInvoiceFromEstimate($estimate, $estimate->lead);

            return response()->json([
                'success' => true,
                'invoice_hash' => $invoice->hash,
                'message' => 'Orçamento aceito! Redirecionando para pagamento...'
            ]);
        } catch (\Exception $e) {
            \Log::error('AcceptWithData error', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 422);
        }
    }

    // Helper: create invoice from estimate
    private function createInvoiceFromEstimate($estimate, $lead)
    {
        $invoice = \App\Models\Invoice::create([
            'type' => $estimate->type,
            'company_id' => $estimate->company_id,
            'user_company_id' => $estimate->user_company_id,
            'hash' => bin2hex(random_bytes(12)),
            'date' => $estimate->date ?? now()->toDateString(),
            'duedate' => $estimate->duedate ?? now()->addDays(7)->toDateString(),
            'subtotal' => $estimate->subtotal,
            'total_tax' => $estimate->total_tax,
            'discount' => $estimate->discount,
            'discount_type' => $estimate->discount_type,
            'discount_value' => $estimate->discount_value,
            'total' => $estimate->total,
            'value' => $estimate->value ?? 0,
            'status' => 'pending',
            'clientnote' => $estimate->client_note,
            'adminnote' => $estimate->admin_note,
            'coupon_id' => $estimate->coupon_id,
            'collaborator_id' => $estimate->collaborator_id,
            'lead_id' => $estimate->lead_id,
            'is_recurring' => $estimate->is_recurring,
            'recurrence_period' => $estimate->recurrence_period,
            'infinite_recurrence' => $estimate->infinite_recurrence,
            'total_cycles' => $estimate->total_cycles,
        ]);

        // Copy items from estimate to invoice
        foreach ($estimate->estimateItems as $item) {
            \App\Models\InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'name' => $item->name ?: ($item->description ?: 'Item'),
                'description' => $item->description,
                'unit' => $item->unit ?? 1,
                'value' => $item->value ?? 0,
                'tax_id' => $item->tax_id ?? null,
                'item_order' => $item->item_order ?? 0,
            ]);
        }

        // Link estimate to invoice
        $estimate->update(['invoice_id' => $invoice->id]);

        return $invoice;
    }

    // Get invoice hash by invoice_id (public endpoint for redirects)
    public function getInvoiceHash($invoiceId)
    {
        // Validate that invoiceId is a valid integer
        if (!is_numeric($invoiceId) || $invoiceId <= 0) {
            return response()->json(['success' => false, 'error' => 'ID da fatura inválido'], 400);
        }

        $invoice = \App\Models\Invoice::find((int)$invoiceId);
        
        if (!$invoice) {
            return response()->json(['success' => false, 'error' => 'Fatura não encontrada'], 404);
        }

        // Verify invoice has a valid hash
        if (!$invoice->hash) {
            return response()->json(['success' => false, 'error' => 'Fatura sem hash público'], 500);
        }

        return response()->json(['success' => true, 'invoice_hash' => $invoice->hash, 'invoice_id' => $invoice->id], 200);
    }

    // Check if company already exists by data (for lead validation)
    public function checkCompanyExists(Request $request)
    {
        // Map lead fields to company table fields
        // Lead stores: company_document, company_email, company_phone
        // Companies table stores: document, email, phone
        $fieldMap = [
            'company_document' => 'document',
            'company_email' => 'email',
            'company_phone' => 'phone',
        ];

        $foundMatches = [];

        foreach ($fieldMap as $leadField => $companyField) {
            $value = $request->input($leadField);
            if (!$value || !trim($value)) {
                continue;
            }

            // Compare lead's company_* field with companies table's corresponding field
            $company = \App\Models\Company::where($companyField, trim($value))->first();
            if ($company) {
                $foundMatches[] = [
                    'field' => $leadField,
                    'value' => trim($value),
                    'company_id' => $company->id,
                    'company_name' => $company->name,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'exists' => count($foundMatches) > 0,
            'matches' => $foundMatches,
        ]);
    }

    // Check if lead data already exists (email/phone in users or companies)
    public function checkLeadExists(Request $request)
    {
        // Validate input
        $request->validate([
            'email' => 'nullable|email',
            'phone' => 'nullable|string',
        ]);

        $foundMatches = [];
        $email = $request->input('email');
        $phone = $request->input('phone');

        // Check email in users table
        if (!empty($email)) {
            $emailLower = strtolower(trim($email));
            if (\App\Models\User::whereRaw('LOWER(email) = ?', [$emailLower])->exists()) {
                $foundMatches[] = [
                    'field' => 'email',
                    'label' => 'Email',
                    'message' => 'Este email já está registrado em usuários',
                    'source' => 'users'
                ];
            }
            
            // Check email in companies table
            if (\App\Models\Company::whereRaw('LOWER(email) = ?', [$emailLower])->exists()) {
                $foundMatches[] = [
                    'field' => 'email',
                    'label' => 'Email',
                    'message' => 'Este email já está registrado em empresas',
                    'source' => 'companies'
                ];
            }
        }

        // Check phone in users table
        if (!empty($phone)) {
            $phoneTrimmed = trim($phone);
            if (\App\Models\User::where('phone', $phoneTrimmed)->exists()) {
                $foundMatches[] = [
                    'field' => 'phone',
                    'label' => 'Telefone',
                    'message' => 'Este telefone já está registrado em usuários',
                    'source' => 'users'
                ];
            }

            // Check phone in companies table
            if (\App\Models\Company::where('phone', $phoneTrimmed)->exists()) {
                $foundMatches[] = [
                    'field' => 'phone',
                    'label' => 'Telefone',
                    'message' => 'Este telefone já está registrado em empresas',
                    'source' => 'companies'
                ];
            }
        }

        return response()->json([
            'success' => true,
            'exists' => count($foundMatches) > 0,
            'matches' => $foundMatches,
        ]);
    }

    /**
     * Generate invoice from estimate for companies (non-lead estimates)
     */
    private function generateInvoiceFromEstimate(Estimate $estimate)
    {
        DB::beginTransaction();

        try {
            // Create invoice from estimate
            $invoice = \App\Models\Invoice::create([
                'type' => $estimate->type,
                'company_id' => $estimate->company_id,
                'user_company_id' => $estimate->user_company_id,
                'hash' => bin2hex(random_bytes(12)),
                'date' => $estimate->date ?? now()->toDateString(),
                'duedate' => $estimate->duedate ?? now()->addDays(7)->toDateString(),
                'subtotal' => $estimate->subtotal,
                'total_tax' => $estimate->total_tax,
                'discount' => $estimate->discount,
                'discount_type' => $estimate->discount_type,
                'discount_value' => $estimate->discount_value,
                'total' => $estimate->total,
                'value' => $estimate->value ?? 0,
                'status' => \App\Enums\StatusEnum::INVOICE_PENDING,
                'clientnote' => $estimate->client_note,
                'adminnote' => $estimate->admin_note,
                'coupon_id' => $estimate->coupon_id,
                'coupon_discount' => $estimate->coupon_discount ?? 0,
                'is_recurring' => $estimate->is_recurring,
                'recurrence_period' => $estimate->recurrence_period,
                'infinite_recurrence' => $estimate->infinite_recurrence,
                'total_cycles' => $estimate->total_cycles,
                'cycle_number' => 1,
            ]);

            // Copy items from estimate to invoice
            if ($estimate->items) {
                foreach ($estimate->items as $item) {
                    $invoice->items()->create([
                        'name' => $item->name,
                        'description' => $item->description,
                        'quantity' => $item->quantity,
                        'unit_value' => $item->unit_value,
                        'discount' => $item->discount ?? 0,
                        'discount_type' => $item->discount_type ?? 'value',
                        'value' => $item->value,
                    ]);
                }
            }

            // Link invoice to estimate
            $estimate->invoice_id = $invoice->id;
            $estimate->status = 'accepted';
            $estimate->save();

            // Generate recurring invoices if needed
            if ($invoice->is_recurring && $invoice->recurrence_period && $invoice->recurrence_period !== 'none') {
                $service = new \App\Services\InvoiceService();
                $service->generateRecurringInvoices($invoice);
            }

            DB::commit();

            return $invoice;

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error generating invoice from estimate', [
                'estimate_id' => $estimate->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}
