<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Invoice;
use App\Services\InvoiceService;

class InvoicePaymentController extends Controller
{
    public function store(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'value' => 'required|numeric|min:0.01',
            'payer_company_id' => 'nullable|exists:companies,id',
            'payer_user_id' => 'nullable|exists:users,id',
            'paymentmode' => 'nullable|string',
            'paymentmethod' => 'nullable|string',
            'transactionid' => 'nullable|string',
            'note' => 'nullable|string',
        ]);

        $service = new InvoiceService();
        $payment = $service->recordPayment($invoice, $data);

        return redirect()->route('admin.invoices.edit', $invoice->id)->with('success', 'Pagamento registrado.');
    }
}
