<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Invoice;
use App\Services\InvoiceService;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->input('q');
        $query = Invoice::query();
        if ($q) {
            $query->where('hash', 'like', "%{$q}%");
        }
        $invoices = $query->orderBy('created_at', 'desc')->paginate(15);

        return Inertia::render('admin/invoices/Index', [
            'invoices' => $invoices
        ]);
    }

    public function create()
    {
        return Inertia::render('admin/invoices/Create');
    }

    public function store(Request $request)
    {
        // Accept same payload as update, including items
        $data = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'user_company_id' => 'nullable|exists:companies,id',
            'type' => 'required|string',
            'date' => 'nullable|date',
            'duedate' => 'nullable|date',
            'items' => 'nullable|array',
            'items.*.name' => 'required_with:items|string',
            'items.*.qty' => 'nullable|numeric',
            'items.*.unit_value' => 'nullable|numeric',
            'items.*.tax' => 'nullable|numeric',
            'items.*.tax2' => 'nullable|numeric',
        ]);

        $data['hash'] = bin2hex(random_bytes(16));
        $invoice = Invoice::create(array_merge($data, ['subtotal' => 0, 'total' => 0]));

        // If items provided, persist and calculate totals
        if (!empty($data['items'])) {
            $service = new InvoiceService();
            $service->persistItemsAndTotals($invoice, $data['items']);
        }

        return redirect()->route('admin.invoices.edit', $invoice->id)->with('success', 'Fatura criada.');
    }

    public function edit(Invoice $invoice)
    {
        $invoice->load(['items','payments']);
        return Inertia::render('admin/invoices/Edit', ['invoice' => $invoice]);
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['items','payments']);
        return Inertia::render('admin/invoices/Show', ['invoice' => $invoice]);
    }

    public function update(Request $request, Invoice $invoice)
    {
        // Accept invoice fields and items array
        $data = $request->validate([
            'clientnote' => 'nullable|string',
            'adminnote' => 'nullable|string',
            'items' => 'nullable|array',
            'items.*.name' => 'required_with:items|string',
            'items.*.qty' => 'nullable|numeric',
            'items.*.unit_value' => 'nullable|numeric',
            'items.*.tax' => 'nullable|numeric',
            'items.*.tax2' => 'nullable|numeric',
        ]);

        // update notes
        $invoice->update([ 'clientnote' => $data['clientnote'] ?? $invoice->clientnote, 'adminnote' => $data['adminnote'] ?? $invoice->adminnote ]);

        // persist items and recalc totals if provided
        if (!empty($data['items']) && is_array($data['items'])) {
            $service = new InvoiceService();
            $service->persistItemsAndTotals($invoice, $data['items']);
        }

        return redirect()->route('admin.invoices.edit', $invoice->id)->with('success', 'Fatura atualizada.');
    }

    public function destroy(Invoice $invoice)
    {
        $invoice->delete();
        return redirect()->route('admin.invoices.index');
    }
}
