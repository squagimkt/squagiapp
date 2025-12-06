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

    // Public accept: convert estimate to invoice and return invoice info (for redirect to payment)
    public function accept(Request $request, $hash)
    {
        $estimate = Estimate::where('hash', $hash)->with(['estimateItems'])->firstOrFail();

        // If already converted, return existing invoice info
        if ($estimate->invoice_id) {
            $invoice = \App\Models\Invoice::find($estimate->invoice_id);
            if ($request->wantsJson() || $request->isJson()) {
                return response()->json(['success' => true, 'invoice_id' => $invoice->id, 'invoice_hash' => $invoice->hash]);
            }
            return redirect("/invoices/{$invoice->hash}/pay");
        }

        try {
            // Marcar orçamento como aceito
            $estimate->status = \App\Enums\StatusEnum::ESTIMATE_ACCEPTED;
            $estimate->save();

            // Criar fatura a partir do orçamento
            $invoice = \App\Models\Invoice::create([
                'type' => $estimate->type,
                'company_id' => $estimate->company_id,
                'user_company_id' => $estimate->user_company_id,
                'hash' => bin2hex(random_bytes(12)),
                'date' => $estimate->date,
                'duedate' => $estimate->duedate,
                'subtotal' => $estimate->subtotal,
                'total_tax' => $estimate->total_tax,
                'discount' => $estimate->discount,
                'discount_type' => $estimate->discount_type,
                'discount_value' => $estimate->discount_value,
                'total' => $estimate->total,
                'status' => 'pendente',
                'clientnote' => $estimate->client_note,
                'adminnote' => $estimate->admin_note,
                'coupon_id' => $estimate->coupon_id,
                'collaborator_id' => $estimate->collaborator_id,
                'is_recurring' => $estimate->is_recurring,
                'recurrence_period' => $estimate->recurrence_period,
                'infinite_recurrence' => $estimate->infinite_recurrence,
                'total_cycles' => $estimate->total_cycles,
            ]);

            // Copiar items do estimate_items
            if ($estimate->estimateItems && count($estimate->estimateItems) > 0) {
                foreach ($estimate->estimateItems as $item) {
                    \App\Models\InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'name' => $item->name,
                        'description' => $item->description ?? null,
                        'unit' => $item->unit ?? 1,
                        'value' => $item->value ?? 0,
                        'tax_id' => $item->tax_id ? [$item->tax_id] : null,
                        'item_order' => $item->item_order ?? 0,
                    ]);
                }
            }

            // Vincular fatura ao orçamento
            $estimate->invoice_id = $invoice->id;
            $estimate->save();

            if ($request->wantsJson() || $request->isJson()) {
                return response()->json(['success' => true, 'invoice_id' => $invoice->id, 'invoice_hash' => $invoice->hash]);
            }

            return redirect("/invoices/{$invoice->hash}/pay");
        } catch (\Throwable $e) {
            \Log::error('Public\EstimateController@accept error', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            if ($request->wantsJson() || $request->isJson()) {
                return response()->json(['success' => false, 'error' => 'Erro ao aceitar orçamento'], 500);
            }
            return redirect()->back()->with('error', 'Erro ao aceitar orçamento');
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
