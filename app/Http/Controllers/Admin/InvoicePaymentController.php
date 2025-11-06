<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Company;
use App\Models\User;
use App\Services\InvoiceService;
use Inertia\Inertia;

class InvoicePaymentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string',
            'invoice_id' => 'nullable|integer',
            'payer_company_id' => 'nullable|integer',
            'paymentmethod' => 'nullable|string',
            'dateStart' => 'nullable|date',
            'dateEnd' => 'nullable|date',
            'perPage' => 'nullable|integer|min:5|max:100',
            'sortBy' => 'nullable|string|in:id,date,daterecorded,value,paymentmethod',
            'sortOrder' => 'nullable|string|in:asc,desc',
        ]);

        $filters['perPage'] = $filters['perPage'] ?? 15;
        $filters['sortBy'] = $filters['sortBy'] ?? 'daterecorded';
        $filters['sortOrder'] = $filters['sortOrder'] ?? 'desc';

        $query = InvoicePayment::with(['invoice', 'payerCompany', 'payerUser']);

        // Apply filters
        if (!empty($filters['q'])) {
            $q = $filters['q'];
            $query->where(function ($sub) use ($q) {
                $sub->where('transactionid', 'like', "%{$q}%")
                    ->orWhere('note', 'like', "%{$q}%")
                    ->orWhere('id', $q)
                    ->orWhereHas('invoice', function ($invoice) use ($q) {
                        $invoice->where('id', $q)->orWhere('hash', 'like', "%{$q}%");
                    })
                    ->orWhereHas('payerCompany', function ($company) use ($q) {
                        $company->where('name', 'like', "%{$q}%");
                    });
            });
        }

        if (!empty($filters['invoice_id'])) {
            $query->where('invoice_id', $filters['invoice_id']);
        }

        if (!empty($filters['payer_company_id'])) {
            $query->where('payer_company_id', $filters['payer_company_id']);
        }

        if (!empty($filters['paymentmethod'])) {
            $query->where('paymentmethod', $filters['paymentmethod']);
        }

        if (!empty($filters['dateStart'])) {
            $query->whereDate('date', '>=', $filters['dateStart']);
        }

        if (!empty($filters['dateEnd'])) {
            $query->whereDate('date', '<=', $filters['dateEnd']);
        }

        $payments = $query->orderBy($filters['sortBy'], $filters['sortOrder'])
                          ->paginate($filters['perPage'])
                          ->withQueryString();

        // Calculate statistics
        $totalValue = $query->sum('value');
        $totalCount = $query->count();

        return Inertia::render('admin/payments/Index', [
            'payments' => $payments,
            'filters' => $filters,
            'statistics' => [
                'totalValue' => $totalValue,
                'totalCount' => $totalCount,
            ]
        ]);
    }

    public function create()
    {
        return Inertia::render('admin/payments/Create');
    }

    public function store(Request $request, Invoice $invoice = null)
    {
        $data = $request->validate([
            'invoice_id' => $invoice ? 'nullable' : 'required|exists:invoices,id',
            'value' => 'required|numeric|min:0.01',
            'payer_company_id' => 'nullable|exists:companies,id',
            'payer_user_id' => 'nullable|exists:users,id',
            'paymentmode' => 'nullable|string',
            'paymentmethod' => 'required|string',
            'date' => 'required|date',
            'transactionid' => 'nullable|string|max:255',
            'note' => 'nullable|string',
        ]);

        // If called from invoice context, use that invoice
        if ($invoice) {
            $data['invoice_id'] = $invoice->id;
        }

        $data['daterecorded'] = now();

        $payment = InvoicePayment::create($data);

        // Update invoice status if applicable
        $invoiceModel = Invoice::find($data['invoice_id']);
        if ($invoiceModel) {
            $service = new InvoiceService();
            $service->updateInvoiceStatus($invoiceModel);
        }

        if ($request->isJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pagamento registrado com sucesso!',
                'payment' => $payment->load(['invoice', 'payerCompany', 'payerUser']),
            ], 201);
        }

        if ($invoice) {
            return redirect()->route('admin.invoices.edit', $invoice->id)->with('success', 'Pagamento registrado.');
        }

        return redirect()->route('admin.payments.index')->with('success', 'Pagamento criado com sucesso!');
    }

    public function show(InvoicePayment $payment)
    {
        $payment->load(['invoice.company', 'payerCompany', 'payerUser']);
        
        return Inertia::render('admin/payments/Show', [
            'payment' => $payment
        ]);
    }

    public function edit(InvoicePayment $payment)
    {
        $payment->load(['invoice', 'payerCompany', 'payerUser']);
        
        return Inertia::render('admin/payments/Edit', [
            'payment' => $payment
        ]);
    }

    public function update(Request $request, InvoicePayment $payment)
    {
        $data = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'value' => 'required|numeric|min:0.01',
            'payer_company_id' => 'nullable|exists:companies,id',
            'payer_user_id' => 'nullable|exists:users,id',
            'paymentmode' => 'nullable|string',
            'paymentmethod' => 'required|string',
            'date' => 'required|date',
            'transactionid' => 'nullable|string|max:255',
            'note' => 'nullable|string',
        ]);

        $payment->update($data);

        // Update invoice status if applicable
        if ($payment->invoice) {
            $service = new InvoiceService();
            $service->updateInvoiceStatus($payment->invoice);
        }

        if ($request->isJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pagamento atualizado com sucesso!',
                'payment' => $payment->load(['invoice', 'payerCompany', 'payerUser']),
            ]);
        }

        return redirect()->route('admin.payments.index')->with('success', 'Pagamento atualizado com sucesso!');
    }

    public function destroy(InvoicePayment $payment)
    {
        $invoice = $payment->invoice;
        $payment->delete();

        // Update invoice status after payment deletion
        if ($invoice) {
            $service = new InvoiceService();
            $service->updateInvoiceStatus($invoice);
        }

        return redirect()->route('admin.payments.index')->with('success', 'Pagamento excluído com sucesso!');
    }

    // Public receipt view
    public function receipt($hash)
    {
        $payment = InvoicePayment::where('id', $hash)
            ->orWhere('transactionid', $hash)
            ->firstOrFail();
            
        $payment->load(['invoice.company', 'payerCompany', 'payerUser']);

        return Inertia::render('public/PaymentReceipt', [
            'payment' => $payment
        ]);
    }
}
