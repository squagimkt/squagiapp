<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class ExpenseController extends Controller
{
    /**
     * Lista todas as despesas
     */
    public function index(Request $request)
    {
        $q = $request->input('q', '');
        $perPage = $request->input('perPage', 10);
        $status = $request->input('status', '');
        $type = $request->input('type', '');
        $dateStart = $request->input('dateStart', '');
        $dateEnd = $request->input('dateEnd', '');

        $query = Expense::with(['category', 'user', 'company', 'payments']);

        // Filtro de busca
        if ($q) {
            $query->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%")
                    ->orWhere('comment', 'like', "%{$q}%");
            });
        }

        // Filtro por status
        if ($status) {
            $query->where('status', $status);
        }

        // Filtro por tipo
        if ($type) {
            $query->where('type', $type);
        }

        // Filtro por data
        if ($dateStart) {
            $query->whereDate('payment_limit_date', '>=', $dateStart);
        }
        if ($dateEnd) {
            $query->whereDate('payment_limit_date', '<=', $dateEnd);
        }

        $expenses = $query->orderBy('payment_limit_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return Inertia::render('admin/expenses/index', [
            'expenses' => [
                'data' => ExpenseResource::collection($expenses->items()),
                'meta' => [
                    'current_page' => $expenses->currentPage(),
                    'last_page' => $expenses->lastPage(),
                    'per_page' => $expenses->perPage(),
                    'total' => $expenses->total(),
                    'from' => $expenses->firstItem() ?? 0,
                    'to' => $expenses->lastItem() ?? 0,
                ],
            ],
            'filters' => [
                'q' => $q,
                'perPage' => $perPage,
                'status' => $status,
                'type' => $type,
                'dateStart' => $dateStart,
                'dateEnd' => $dateEnd,
            ],
            'statistics' => $this->getStatistics(),
        ]);
    }

    /**
     * Mostra o formulário de criação
     */
    public function create()
    {
        $categories = ExpenseCategory::orderBy('name')->get();
        $users = User::where('role', 'user')->orderBy('first_name')->get();
        $companies = Company::where('status', true)->orderBy('name')->get();

        return Inertia::render('admin/expenses/create', [
            'categories' => $categories,
            'users' => $users,
            'companies' => $companies,
        ]);
    }

    /**
     * Armazena uma nova despesa
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'type' => 'required|in:fixa,variável',
            'comment' => 'nullable|string',
            'status' => 'required|in:pendente,pago,cancelado,reembolso',
            'payment_limit_date' => 'nullable|date',
            'category_id' => 'required|exists:expense_categories,id',
            'value' => 'required|numeric|min:0',
            'infinite_recurrence' => 'boolean',
            'recurrence_period' => 'nullable|string|max:50',
            'billable' => 'boolean',
            'user_id' => 'nullable|exists:users,id',
            'company_id' => 'nullable|exists:companies,id',
            'code' => 'nullable|string|max:255',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        // Validação: apenas user_id OU company_id
        if (!empty($validated['user_id']) && !empty($validated['company_id'])) {
            return back()->withErrors(['error' => 'Selecione apenas Usuário OU Empresa, não ambos.']);
        }

        if (empty($validated['user_id']) && empty($validated['company_id'])) {
            return back()->withErrors(['error' => 'Selecione um Usuário OU uma Empresa.']);
        }

        // Upload de arquivo
        if ($request->hasFile('file')) {
            $validated['file'] = $request->file('file')->store('expenses', 'public');
        }

        $expense = Expense::create($validated);

        return redirect()->route('expenses.view', $expense->id)
            ->with('success', 'Despesa cadastrada com sucesso!');
    }

    /**
     * Exibe uma despesa específica
     */
    public function edit(Expense $expense)
    {
        $expense->load(['category', 'user', 'company', 'payments']);

        $categories = ExpenseCategory::orderBy('name')->get();
        $users = User::where('role', 'user')->orderBy('first_name')->get();
        $companies = Company::where('status', true)->orderBy('name')->get();

        return Inertia::render('admin/expenses/view', [
            'expense' => new ExpenseResource($expense),
            'categories' => $categories,
            'users' => $users,
            'companies' => $companies,
        ]);
    }

    /**
     * Atualiza uma despesa
     */
    public function update(Request $request, Expense $expense)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'type' => 'required|in:fixa,variável',
            'comment' => 'nullable|string',
            'status' => 'required|in:pendente,pago,cancelado,reembolso',
            'payment_limit_date' => 'nullable|date',
            'category_id' => 'required|exists:expense_categories,id',
            'value' => 'required|numeric|min:0',
            'infinite_recurrence' => 'boolean',
            'recurrence_period' => 'nullable|string|max:50',
            'billable' => 'boolean',
            'user_id' => 'nullable|exists:users,id',
            'company_id' => 'nullable|exists:companies,id',
            'code' => 'nullable|string|max:255',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        // Validação: apenas user_id OU company_id
        if (!empty($validated['user_id']) && !empty($validated['company_id'])) {
            return back()->withErrors(['error' => 'Selecione apenas Usuário OU Empresa, não ambos.']);
        }

        if (empty($validated['user_id']) && empty($validated['company_id'])) {
            return back()->withErrors(['error' => 'Selecione um Usuário OU uma Empresa.']);
        }

        // Upload de arquivo
        if ($request->hasFile('file')) {
            // Remove arquivo antigo
            if ($expense->file) {
                Storage::disk('public')->delete($expense->file);
            }
            $validated['file'] = $request->file('file')->store('expenses', 'public');
        }

        $expense->update($validated);

        return back()->with('success', 'Despesa atualizada com sucesso!');
    }

    /**
     * Remove uma despesa
     */
    public function destroy(Expense $expense)
    {
        // Remove arquivo se existir
        if ($expense->file) {
            Storage::disk('public')->delete($expense->file);
        }

        // Remove pagamentos associados
        foreach ($expense->payments as $payment) {
            if ($payment->file) {
                Storage::disk('public')->delete($payment->file);
            }
            $payment->delete();
        }

        $expense->delete();

        return redirect()->route('expenses.index')
            ->with('success', 'Despesa excluída com sucesso!');
    }

    /**
     * Obtém estatísticas das despesas
     */
    protected function getStatistics()
    {
        $currentMonth = now()->month;
        $currentYear = now()->year;

        return [
            'total' => Expense::count(),
            'pending' => Expense::where('status', 'pendente')->count(),
            'paid' => Expense::where('status', 'pago')->count(),
            'overdue' => Expense::overdue()->count(),
            'total_value' => Expense::sum('value'),
            'pending_value' => Expense::where('status', 'pendente')->sum('value'),
            'paid_value' => Expense::where('status', 'pago')->sum('value'),
            'month_total' => Expense::whereYear('payment_limit_date', $currentYear)
                ->whereMonth('payment_limit_date', $currentMonth)
                ->sum('value'),
            'month_paid' => Expense::whereYear('payment_limit_date', $currentYear)
                ->whereMonth('payment_limit_date', $currentMonth)
                ->where('status', 'pago')
                ->sum('value'),
        ];
    }
}
