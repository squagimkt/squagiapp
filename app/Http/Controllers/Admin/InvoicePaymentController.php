<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Company;
use App\Models\User;
use App\Services\InvoiceService;
use App\Enums\StatusEnum;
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

        $filters['perPage'] = $filters['perPage'] ?? 10;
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

    public function createFromInvoice($invoiceId)
    {
        // Buscar a fatura pelo ID
        $invoice = Invoice::with(['company', 'lead', 'payments'])->find($invoiceId);
        
        // Se a fatura não existe, redirecionar para a lista de faturas
        if (!$invoice) {
            return redirect()->route('admin.invoices.index')
                ->with('error', 'Fatura não encontrada.');
        }
        
        // Verificar se a fatura pode receber pagamentos
        if (!$invoice->canReceivePayments()) {
            $message = 'Esta fatura não pode receber pagamentos.';
            if ($invoice->balance_amount <= 0) {
                $message = 'Esta fatura já está totalmente paga.';
            } elseif (strtolower($invoice->status) !== StatusEnum::INVOICE_PENDING) {
                $message = 'Esta fatura não pode receber pagamentos pois não está pendente.';
            }
            
            return redirect()->route('admin.invoices.index')->with('error', $message);
        }
        
        // Buscar usuários da empresa da fatura com role 'user'
        $companyUsers = collect();
        if ($invoice->company) {
            $companyUsers = \App\Models\CompanyUser::where('company_id', $invoice->company->id)
                ->with('user')
                ->get()
                ->map(function($companyUser) {
                    return $companyUser->user;
                })
                ->filter(function($user) {
                    return $user && $user->role === 'user';
                });
        }
        
        // Se não há usuários da empresa, buscar todos os usuários com role 'user' como fallback
        if ($companyUsers->isEmpty()) {
            $companyUsers = \App\Models\User::where('role', 'user')
                ->select('id', 'first_name', 'last_name', 'email')
                ->get();
        }
        
        // Refresh para garantir que os accessors são recalculados
        $invoice->refresh();
        
        return Inertia::render('admin/payments/Create', [
            'invoice' => $invoice->append(['paid_amount', 'balance_amount']),
            'balanceAmount' => $invoice->balance_amount,
            'totalPaid' => $invoice->paid_amount,
            'companyUsers' => $companyUsers->values()
        ]);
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

        // Buscar a fatura para validações
        $invoiceModel = Invoice::with('payments')->find($data['invoice_id']);
        
        if (!$invoiceModel) {
            return response()->json(['message' => 'Fatura não encontrada.'], 404);
        }

        // Verificar se a fatura ainda pode receber pagamentos
        if (!$invoiceModel->canReceivePayments()) {
            return response()->json([
                'message' => 'Esta fatura não pode mais receber pagamentos.'
            ], 422);
        }

        // Verificar se o valor do pagamento não excede o saldo devedor
        if ($data['value'] > $invoiceModel->balance_amount) {
            return response()->json([
                'message' => "O valor do pagamento não pode ser maior que o saldo devedor (R$ " . number_format($invoiceModel->balance_amount, 2, ',', '.') . ")."
            ], 422);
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
        $payment->load(['invoice.company', 'invoice.lead', 'payerCompany', 'payerUser']);
        
        return Inertia::render('admin/payments/Show', [
            'payment' => $payment
        ]);
    }

    public function edit(InvoicePayment $payment)
    {
        $payment->load(['invoice.company', 'invoice.lead', 'payerCompany', 'payerUser']);
        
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

    public function destroy($paymentId)
    {
        try {
            $payment = InvoicePayment::findOrFail($paymentId);
            $invoice = $payment->invoice;
            $payment->delete();

            // Atualiza status da fatura após remoção
            if ($invoice) {
                $service = new InvoiceService();
                $service->updateInvoiceStatus($invoice);
            }

            // Se for uma requisição Inertia, sempre redireciona (evita erro de 'plain JSON response')
            if (request()->hasHeader('X-Inertia')) {
                return redirect()->route('admin.payments.index')
                    ->with('success', 'Pagamento excluído com sucesso!');
            }

            // API / JSON tradicional
            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Pagamento excluído com sucesso!'
                ]);
            }

            return redirect()->route('admin.payments.index')
                ->with('success', 'Pagamento excluído com sucesso!');

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            if (request()->hasHeader('X-Inertia')) {
                return redirect()->route('admin.payments.index')
                    ->with('error', 'Pagamento não encontrado.');
            }
            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pagamento não encontrado. Pode ter sido removido anteriormente.'
                ], 404);
            }
            return redirect()->route('admin.payments.index')
                ->with('error', 'Pagamento não encontrado.');

        } catch (\Exception $e) {
            if (request()->hasHeader('X-Inertia')) {
                return redirect()->route('admin.payments.index')
                    ->with('error', 'Erro ao excluir pagamento.');
            }
            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro interno do servidor ao excluir pagamento.'
                ], 500);
            }
            return redirect()->route('admin.payments.index')
                ->with('error', 'Erro ao excluir pagamento.');
        }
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
