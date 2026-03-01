<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use App\Models\Company;
use App\Enums\StatusEnum;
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
        $this->authorize('viewAny', Expense::class);
        $request->validate([
            'q' => 'nullable|string|max:255',
            'status' => 'nullable|string|max:255',
            'type' => 'nullable|string|max:255',
            'dateStart' => 'nullable|date',
            'dateEnd' => 'nullable|date',
            'perPage' => 'nullable|integer|in:0,10,25,50,100,1000'
        ]);
        $q = $request->input('q', '');
        $perPage = (int) $request->input('perPage', 25);
        $status = $request->input('status', '');
        $type = $request->input('type', '');
        // Normaliza valores simples de filtros para evitar discrepâncias (acentos/caixa)
        if (is_string($status)) {
            $status = strtolower(trim($status));
        }
        if (is_string($type)) {
            $type = strtolower(trim($type));
            if ($type === 'variavel') { // aceita sem acento
                $type = 'variável';
            }
        }

        // Define data padrão baseada em São Paulo (3 meses: anterior, atual e próximo)
        $today = now('America/Sao_Paulo');
        $defaultStart = $today->copy()->subMonth()->startOfMonth()->format('Y-m-d'); // Primeiro dia do mês anterior
        $defaultEnd = $today->copy()->addMonth()->endOfMonth()->format('Y-m-d');     // Último dia do próximo mês

        $dateStart = $request->input('dateStart', $defaultStart);
        $dateEnd = $request->input('dateEnd', $defaultEnd);

        // Normaliza datas caso venham em formato brasileiro (dd/mm/YYYY)
        if ($dateStart && str_contains($dateStart, '/')) {
            try {
                $dateStart = \Carbon\Carbon::createFromFormat('d/m/Y', $dateStart)->format('Y-m-d');
            } catch (\Throwable $e) {
            }
        }
        if ($dateEnd && str_contains($dateEnd, '/')) {
            try {
                $dateEnd = \Carbon\Carbon::createFromFormat('d/m/Y', $dateEnd)->format('Y-m-d');
            } catch (\Throwable $e) {
            }
        }

        // Detecta se o usuário forneceu datas explicitamente via querystring
        $explicitDates = $request->has('dateStart') || $request->has('dateEnd');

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
            if ($status === 'atrasado') {
                // Atrasado: apenas pendentes com data vencida
                $query->where('status', StatusEnum::EXPENSE_PENDING)
                    ->whereNotNull('payment_limit_date')
                    ->where('payment_limit_date', '<', now()->startOfDay());
            } elseif ($status === 'pending') {
                // Pendente: todas as pendentes (incluindo atrasadas e parciais)
                $query->where('status', StatusEnum::EXPENSE_PENDING);
            } elseif ($status === 'partial') {
                // Parcial: despesas pendentes que têm pagamento parcial
                // Serão filtradas após calcular status_label
                $query->where('status', StatusEnum::EXPENSE_PENDING);
            } else {
                // Outros status: paid, canceled, refund
                $query->where('status', $status);
            }
        }

        // Filtro por tipo
        if ($type) {
            $query->where('type', $type);
        }

        // Filtro por data
        // Para o filtro especial "atrasado", não limitamos por período, para listar todos os atrasados.
        if ($status !== 'atrasado') {
            // Quando o usuário não fornece datas explicitamente, mostramos tanto as despesas no período padrão quanto as sem data
            $query->where(function ($q) use ($dateStart, $dateEnd, $explicitDates) {
                $q->where(function ($subQ) use ($dateStart, $dateEnd) {
                    if ($dateStart) {
                        $subQ->whereDate('payment_limit_date', '>=', $dateStart);
                    }
                    if ($dateEnd) {
                        $subQ->whereDate('payment_limit_date', '<=', $dateEnd);
                    }
                });

                // Se não houver filtro explícito de data, inclui também despesas sem data
                if (!$explicitDates) {
                    $q->orWhereNull('payment_limit_date');
                }
            });
        }

        $orderedQuery = $query->orderBy('payment_limit_date', 'desc')
            ->orderBy('created_at', 'desc');

        // Store the original status filter for post-processing
        $statusFilter = $status;

        // Se perPage é 0 ou negativo, retorna todos os registros sem paginação
        if ($perPage <= 0) {
            $expensesData = $orderedQuery->get();
            
            // Map expenses to add calculated status_label
            $expensesData = $expensesData->map(function ($expense) {
                $paidValue = $expense->payments ? $expense->payments->sum('value') : 0;
                
                // Determine status_label: calculates 'partial' if partially paid
                $statusLabel = $expense->status;
                if ($statusLabel === StatusEnum::EXPENSE_PENDING && $paidValue > 0.01 && $paidValue < $expense->value) {
                    $statusLabel = 'partial';
                }
                
                $expense->status_label = $statusLabel;
                return $expense;
            });

            $expenses = [
                'data' => ExpenseResource::collection($expensesData)->resolve(),
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $expensesData->count(),
                    'total' => $expensesData->count(),
                    'from' => 1,
                    'to' => $expensesData->count(),
                ],
            ];
        } else {
            $expenses = $orderedQuery->paginate($perPage)->withQueryString();
            
            // Map expenses to add calculated status_label
            $expenses->getCollection()->transform(function ($expense) {
                $paidValue = $expense->payments ? $expense->payments->sum('value') : 0;
                
                // Determine status_label: calculates 'partial' if partially paid
                $statusLabel = $expense->status;
                if ($statusLabel === StatusEnum::EXPENSE_PENDING && $paidValue > 0.01 && $paidValue < $expense->value) {
                    $statusLabel = 'partial';
                }
                
                $expense->status_label = $statusLabel;
                return $expense;
            });

            // Filter items if filtering by 'partial' status
            if ($statusFilter === 'partial') {
                $filtered = $expenses->getCollection()->filter(function ($expense) {
                    return $expense->status_label === 'partial';
                });
                
                // Rebuild the paginated collection
                $total = $filtered->count();
                $perPageNum = $expenses->perPage();
                $currentPage = $expenses->currentPage();
                $offset = ($currentPage - 1) * $perPageNum;
                
                $paginatedItems = $filtered->slice($offset, $perPageNum)->values();
                
                // Create a new paginator with the filtered results
                $expenses->setCollection($paginatedItems);
            }

            $expenses = [
                'data' => ExpenseResource::collection($expenses->items())->resolve(),
                'meta' => [
                    'current_page' => $expenses->currentPage(),
                    'last_page' => $expenses->lastPage(),
                    'per_page' => $expenses->perPage(),
                    'total' => $expenses->total(),
                    'from' => $expenses->firstItem() ?? 0,
                    'to' => $expenses->lastItem() ?? 0,
                ],
            ];
        }

        return Inertia::render('admin/expenses/index', [
            'expenses' => $expenses,
            'filters' => [
                'q' => $q,
                'perPage' => $perPage,
                'status' => $status,
                'type' => $type,
                'dateStart' => $dateStart,
                'dateEnd' => $dateEnd,
            ],
            'statistics' => $this->getStatistics($dateStart, $dateEnd, $explicitDates),
        ]);
    }

    /**
     * Mostra o formulário de criação
     */
    public function create()
    {
        $this->authorize('create', Expense::class);
        $categories = ExpenseCategory::orderBy('name')->get();
        $users = User::whereIn('role', ['admin', ...User::COLLABORATOR_ROLES])->orderBy('first_name')->get();
        $companies = Company::where('status', true)->orderBy('name')->get();
        $services = \App\Models\Service::orderBy('id')->get();

        return Inertia::render('admin/expenses/create', [
            'categories' => $categories,
            'users' => $users,
            'companies' => $companies,
            'services' => $services,
            'statusOptions' => StatusEnum::getTranslations('expense'),
        ]);
    }

    /**
     * Armazena uma nova despesa
     */
    public function store(Request $request)
    {
        $this->authorize('create', Expense::class);
        // Accept Portuguese labels from frontend by converting to English before validation
        if ($request->filled('status')) {
            $request->merge(['status' => StatusEnum::toEnglish($request->input('status'), 'expense')]);
        }
        // Normaliza data BR se necessário
        if ($request->filled('payment_limit_date') && str_contains($request->input('payment_limit_date'), '/')) {
            try {
                $date = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('payment_limit_date'));
                $request->merge(['payment_limit_date' => $date->format('Y-m-d')]);
            } catch (\Throwable $e) {
            }
        }
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'type' => 'required|in:fixa,variável',
            'comment' => 'nullable|string',
            'status' => 'required|in:pending,paid,canceled,refund,requested,waiting',
            'payment_limit_date' => 'required|date',
            'category_id' => 'required|exists:expense_categories,id',
            'value' => 'required|numeric|min:0.01',
            'infinite_recurrence' => 'boolean',
            'recurrence_period' => 'nullable|string|max:50',
            'billable' => 'boolean',
            'user_id' => 'nullable|exists:users,id',
            'company_id' => 'nullable|exists:companies,id',
            'service_id' => 'nullable|exists:services,id',
            'code' => 'nullable|string|max:255',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:15360',
            // novos campos
            'due_date_reminder' => 'boolean',
            'reminder_days' => 'nullable|integer|min:0',
            'parent_expense_id' => 'nullable|exists:expenses,id',
            'is_parcel' => 'boolean',
            'parcel_number' => 'nullable|string|max:20',
            'total_parcels' => 'nullable|integer|min:1',
            'discount_amount' => 'nullable|numeric|min:0',
            'fine_amount' => ['nullable', 'numeric', 'min:0', function ($attribute, $value, $fail) use ($request) {
                $expenseValue = $request->input('value', 0);
                if ($value > $expenseValue) {
                    $fail('A multa não pode ser maior que o valor da despesa.');
                }
            }],
            'tax_amount' => 'nullable|numeric|min:0',
        ]);

        // Se for parcelamento e não tiver parent_expense_id, é a despesa mestre
        // Garante que a mestre sempre tenha parcel_number = 1
        if (!empty($validated['total_parcels']) && empty($validated['parent_expense_id'])) {
            $validated['parcel_number'] = '1';
            $validated['is_parcel'] = true;
        }

        // Create expense first without file to get the ID
        $expense = Expense::create($validated);

        // Upload de arquivo with expense ID
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store("expenses/{$expense->id}", 'public');
            $expense->update(['file' => $filePath]);
        }

        return redirect()->route('admin.expenses.index')
            ->with('success', 'Despesa cadastrada com sucesso!');
    }

    /**
     * Exibe uma despesa específica
     */
    public function edit(Expense $expense)
    {
        $this->authorize('view', $expense);
        $expense->load(['category', 'user', 'company', 'service', 'payments', 'parentExpense', 'children', 'colabPayments']);

        // Carregar irmãos (despesas que compartilham o mesmo pai)
        if ($expense->parent_expense_id) {
            $expense->load(['parentExpense.children' => function ($query) use ($expense) {
                $query->where('id', '!=', $expense->id);
            }]);
        }

        // Calculate status_label: detects if partially paid
        $paidValue = $expense->payments ? $expense->payments->sum('value') : 0;
        if ($expense->status === StatusEnum::EXPENSE_PENDING && $paidValue > 0.01 && $paidValue < $expense->value) {
            $expense->status_label = 'partial';
        } else {
            $expense->status_label = $expense->status;
        }

        $categories = ExpenseCategory::orderBy('name')->get();
        $users = User::whereIn('role', ['admin', ...User::COLLABORATOR_ROLES])->orderBy('first_name')->get();
        $companies = Company::where('status', true)->orderBy('name')->get();
        $services = \App\Models\Service::orderBy('id')->get();

        // Determina qual view renderizar baseado na rota
        $view = request()->route()->getName() === 'admin.expenses.edit'
            ? 'admin/expenses/edit'
            : 'admin/expenses/view';

        return Inertia::render($view, [
            'expense' => new ExpenseResource($expense),
            'categories' => $categories,
            'users' => $users,
            'companies' => $companies,
            'services' => $services,
            'statusOptions' => StatusEnum::getTranslations('expense'),
        ]);
    }

    /**
     * Atualiza uma despesa
     */
    public function update(Request $request, Expense $expense)
    {
        $this->authorize('update', $expense);
        // Convert incoming Portuguese status label to English before checks/validation
        if ($request->filled('status')) {
            $request->merge(['status' => StatusEnum::toEnglish($request->input('status'), 'expense')]);
        }

        // Despesas pagas não podem ter o status alterado
        if ($expense->status === StatusEnum::EXPENSE_PAID && $request->input('status') !== StatusEnum::EXPENSE_PAID) {
            return back()->withErrors(['error' => 'Despesas pagas não podem ter o status alterado.']);
        }

        // Parcelas com pagamentos (mesmo parciais) não podem ter o status alterado
        if (($expense->is_parcel || $expense->parent_expense_id) && $expense->getTotalPaidAttribute() > 0 && $request->input('status') !== $expense->status) {
            return back()->withErrors(['error' => 'Parcelas com pagamentos não podem ter o status alterado.']);
        }

        // Normaliza data BR se necessário
        if ($request->filled('payment_limit_date') && str_contains($request->input('payment_limit_date'), '/')) {
            try {
                $date = \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('payment_limit_date'));
                $request->merge(['payment_limit_date' => $date->format('Y-m-d')]);
            } catch (\Throwable $e) {
            }
        }
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'type' => 'required|in:fixa,variável',
            'comment' => 'nullable|string',
            'status' => 'required|in:pending,paid,canceled,refund',
            'payment_limit_date' => 'required|date',
            'category_id' => 'required|exists:expense_categories,id',
            'value' => 'required|numeric|min:0.01',
            'infinite_recurrence' => 'boolean',
            'recurrence_period' => 'nullable|string|max:50',
            'billable' => 'boolean',
            'user_id' => 'nullable|exists:users,id',
            'company_id' => 'nullable|exists:companies,id',
            'service_id' => 'nullable|exists:services,id',
            'code' => 'nullable|string|max:255',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:15360',
            // novos campos
            'due_date_reminder' => 'boolean',
            'reminder_days' => 'nullable|integer|min:0',
            'parent_expense_id' => 'nullable|exists:expenses,id',
            'is_parcel' => 'boolean',
            'parcel_number' => 'nullable|string|max:20',
            'total_parcels' => 'nullable|integer|min:1',
            'discount_amount' => 'nullable|numeric|min:0',
            'fine_amount' => ['nullable', 'numeric', 'min:0', function ($attribute, $value, $fail) use ($request) {
                $expenseValue = $request->input('value', 0);
                if ($value > $expenseValue) {
                    $fail('A multa não pode ser maior que o valor da despesa.');
                }
            }],
            'tax_amount' => 'nullable|numeric|min:0',
        ]);

        // Verificar se o novo valor total não fica menor que o valor já pago
        $totalPaid = $expense->getTotalPaidAttribute();
        if ($totalPaid > 0) {
            $newValue = (float)$validated['value'];
            $taxAmount = (float)($validated['tax_amount'] ?? 0);
            $discountAmount = (float)($validated['discount_amount'] ?? 0);
            $fineAmount = (float)($validated['fine_amount'] ?? 0);

            $newTotalValue = $newValue + $taxAmount - $discountAmount + $fineAmount;

            if ($newTotalValue < $totalPaid) {
                $message = "Não é possível alterar o valor da despesa para R$ " . number_format($newTotalValue, 2, ',', '.') .
                    " pois já foi pago o valor de R$ " . number_format($totalPaid, 2, ',', '.') .
                    ". O novo valor total deve ser superior ao valor já pago.";

                return back()->withErrors(['value' => $message])->withInput();
            }
        }

        // Upload de arquivo with expense ID
        if ($request->hasFile('file')) {
            // Remove arquivo antigo
            if ($expense->file) {
                Storage::disk('public')->delete($expense->file);
            }
            $validated['file'] = $request->file('file')->store("expenses/{$expense->id}", 'public');
        }

        $expense->update($validated);

        return back()->with('success', 'Despesa atualizada com sucesso!');
    }

    /**
     * Remove uma despesa
     */
    public function destroy(Expense $expense)
    {
        $this->authorize('delete', $expense);

        // Validações adicionais com mensagens claras
        if ($expense->status === StatusEnum::EXPENSE_PAID) {
            return back()->withErrors(['error' => 'Despesas pagas não podem ser deletadas. Você pode cancelá-la se necessário.']);
        }

        // Parcelas não podem ser deletadas, apenas canceladas
        if ($expense->is_parcel || $expense->parent_expense_id) {
            return back()->withErrors(['error' => 'Parcelas não podem ser deletadas. Altere o status para "canceled" se necessário.']);
        }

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

        // Mantém o usuário na página de origem (empresa, colaborador ou listagem geral)
        // e apenas recarrega os dados com a mensagem de sucesso
        return back()->with('success', 'Despesa excluída com sucesso!');
    }

    /**
     * Obtém estatísticas das despesas
     */
    protected function getStatistics($dateStart = null, $dateEnd = null, bool $explicitDates = false)
    {
        $query = Expense::query();

        // Aplica filtro de data se fornecido
        $query->where(function ($q) use ($dateStart, $dateEnd, $explicitDates) {
            $q->where(function ($subQ) use ($dateStart, $dateEnd) {
                if ($dateStart) {
                    $subQ->whereDate('payment_limit_date', '>=', $dateStart);
                }
                if ($dateEnd) {
                    $subQ->whereDate('payment_limit_date', '<=', $dateEnd);
                }
            });

            // Se não houver filtro explícito de data, inclui também despesas sem data
            if (!$explicitDates) {
                $q->orWhereNull('payment_limit_date');
            }
        });

        // Clone a query para reutilizar
        $baseQuery = clone $query;

        return [
            'total' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', StatusEnum::EXPENSE_PENDING)->count(),
            'paid' => (clone $baseQuery)->where('status', StatusEnum::EXPENSE_PAID)->count(),
            'overdue' => (clone $baseQuery)->where('status', StatusEnum::EXPENSE_PENDING)
                ->whereNotNull('payment_limit_date')
                ->where('payment_limit_date', '<', now()->startOfDay())
                ->count(),
            'total_value' => (clone $baseQuery)->sum('value'),
            'pending_value' => (clone $baseQuery)->where('status', StatusEnum::EXPENSE_PENDING)->sum('value'),
            'paid_value' => (clone $baseQuery)->where('status', StatusEnum::EXPENSE_PAID)->sum('value'),
            'month_total' => 0, // Removido pois agora usamos o período filtrado
            'month_paid' => 0,  // Removido pois agora usamos o período filtrado
        ];
    }
}
