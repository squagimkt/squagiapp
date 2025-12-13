<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Estimate;

class EstimateController extends Controller
{
    // Show public estimate page by hash
    public function show($hash)
    {
        $estimate = Estimate::where('hash', $hash)->with(['estimateItems','company'])->firstOrFail();
        return Inertia::render('public/EstimatePay', ['estimate' => $estimate]);
    }

    // Public accept: return popup data for lead to fill in user+company info
    public function accept(Request $request, $hash)
    {
        $estimate = Estimate::where('hash', $hash)->with(['estimateItems', 'company', 'lead'])->firstOrFail();

        // If already converted, return existing invoice info
        if ($estimate->invoice_id) {
            $invoice = \App\Models\Invoice::find($estimate->invoice_id);
            if ($request->wantsJson() || $request->isJson()) {
                return response()->json(['success' => true, 'invoice_id' => $invoice->id, 'invoice_hash' => $invoice->hash]);
            }
            return redirect("/invoices/{$invoice->hash}/pay");
        }

        // Return popup data for filling in user+company info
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
                        'first_name' => $estimate->lead->first_name,
                        'last_name' => $estimate->lead->last_name,
                        'email' => $estimate->lead->email,
                        'whatsapp' => $estimate->lead->whatsapp,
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
        $estimate = Estimate::where('hash', $request->estimate_hash)->with(['estimateItems', 'lead'])->firstOrFail();

        // If already has invoice, return it
        if ($estimate->invoice_id) {
            $invoice = \App\Models\Invoice::find($estimate->invoice_id);
            return response()->json(['success' => true, 'invoice_hash' => $invoice->hash]);
        }

        try {
            $conversionService = new \App\Services\LeadConversionService();

            $userData = [
                'name' => $request->user_name,
                'email' => $request->user_email,
                'phone' => $request->user_phone,
            ];

            $companyData = [
                'name' => $request->company_name,
                'document' => $request->company_document,
                'email' => $request->company_email,
                'phone' => $request->company_phone,
                'address' => $request->company_address,
                'city' => $request->company_city,
                'state' => $request->company_state,
            ];

            $result = $conversionService->acceptEstimateWithData($estimate, [], $userData, $companyData);

            return response()->json([
                'success' => true,
                'invoice_hash' => $result['invoice_hash'],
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
}
