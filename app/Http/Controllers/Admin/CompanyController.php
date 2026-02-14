<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Company;
use App\Models\Invoice;
use App\Enums\StatusEnum;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $q = trim($request->input('q', ''));
        $page = max(1, (int) $request->input('page', 1));
        $perPage = (int) $request->input('perPage', 25);

        $query = Company::query()->select(['id', 'name', 'email', 'phone', 'state', 'status', 'created_at']);

        if ($q) {
            $query->where(function ($qb) use ($q) {
                if (is_numeric($q)) {
                    $qb->where('id', $q);
                } else {
                    $qb->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('state', 'like', "%{$q}%");
                }
            });
        }

        $query->orderBy('created_at', 'desc');

        // Se perPage é 0, retorna todos os registros sem paginação
        if ($perPage <= 0) {
            $companies = $query->get();
            $companiesData = [
                'data' => $companies->toArray(),
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $companies->count(),
                    'total' => $companies->count(),
                    'from' => 1,
                    'to' => $companies->count(),
                ],
            ];
        } else {
            $companies = $query->paginate($perPage, ['*'], 'page', $page);
            $companiesData = [
                'data' => $companies->items(),
                'meta' => [
                    'current_page' => $companies->currentPage(),
                    'last_page' => $companies->lastPage(),
                    'per_page' => $companies->perPage(),
                    'total' => $companies->total(),
                    'from' => $companies->firstItem() ?? 0,
                    'to' => $companies->lastItem() ?? 0,
                ],
            ];
        }

        // Se for requisição JSON (AJAX), retorna JSON puro
        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json($companiesData);
        }

        return Inertia::render('admin/company/index', [
            'companies' => $companiesData,
            'q' => $q,
            'perPage' => $perPage,
        ]);
    }

    public function create()
    {
        return Inertia::render('admin/company/create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            // Document required: only digits, either 11 (CPF) or 14 (CNPJ)
            'document' => ['required', 'string', 'max:20', 'regex:/^(\d{11}|\d{14})$/'],
            'email' => 'nullable|email|max:150|unique:companies,email',
            'phone' => 'nullable|string|max:20|unique:companies,phone',
            'website' => 'nullable|string|max:255',
            'niche' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:50',
            'state' => 'nullable|string|max:50',
            'city' => 'nullable|string|max:100',
            'status' => 'nullable|boolean',
            'idempotency_key' => 'nullable|string|max:255',
        ]);

        // Check for idempotent duplicate
        if (!empty($data['idempotency_key'])) {
            $existingCompany = Company::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existingCompany) {
                // Return the existing company instead of creating a duplicate
                return redirect()->route('admin.companies.view', ['company' => $existingCompany->id]);
            }
        }

        $data['idempotency_lock_at'] = now();
        $company = Company::create(array_merge($data, ['status' => $data['status'] ?? 1]));

        // After creating a company redirect to its view page
        return redirect()->route('admin.companies.view', ['company' => $company->id]);
    }

    public function edit(Company $company)
    {
        return Inertia::render('admin/company/edit', [
            'company' => $company,
        ]);
    }

    /**
     * View company data
     */
    public function view(Company $company)
    {
        return Inertia::render('admin/company/view', [
            'company' => $company
        ]);
    }

    /**
     * View company team
     */
    public function team(Company $company)
    {
        return Inertia::render('admin/company/team', [
            'company' => $company
        ]);
    }

    /**
     * View company expenses
     */
    public function expenses(Request $request, Company $company)
    {
        $request->validate([
            'q' => 'nullable|string|max:255',
            'status' => 'nullable|string',
            'type' => 'nullable|string',
            'dateStart' => 'nullable|date',
            'dateEnd' => 'nullable|date',
            'perPage' => 'nullable|integer|in:0,10,25,50,100,1000',
        ]);

        $filters = [
            'q' => $request->input('q'),
            'status' => $request->input('status'),
            'type' => $request->input('type'),
            'dateStart' => $request->input('dateStart'),
            'dateEnd' => $request->input('dateEnd'),
            'perPage' => (int) $request->input('perPage', 25),
        ];

        $q = $filters['q'];
        $status = $filters['status'];
        $type = $filters['type'];
        $dateStart = $filters['dateStart'];
        $dateEnd = $filters['dateEnd'];
        $page = max(1, (int) $request->input('page', 1));
        $perPage = $filters['perPage'];

        $query = $company->expenses()->with(['category', 'user', 'company', 'payments']);

        // Search by name or comment
        if ($q) {
            $query->where(function ($qb) use ($q) {
                $qb->where('name', 'like', "%{$q}%")
                    ->orWhere('comment', 'like', "%{$q}%");
            });
        }

        // Filter by status
        if ($status) {
            if ($status === 'atrasado') {
                $query->where('status', StatusEnum::EXPENSE_PENDING)
                    ->where('payment_limit_date', '<', now());
            } elseif ($status === 'partial' || $status === 'parcial') {
                // Despesas com pagamentos parciais (valor pago > 0 e < total)
                $query->whereExists(function ($sub) {
                    $sub->selectRaw('SUM(expense_payments.value)')
                        ->from('expense_payments')
                        ->whereColumn('expense_payments.expense_id', 'expenses.id')
                        ->havingRaw('SUM(expense_payments.value) > 0 AND SUM(expense_payments.value) < expenses.value');
                });
            } elseif ($status === 'pending' || $status === 'pendente') {
                // Pendente: inclui tanto pendentes quanto parciais (ambos têm pendência)
                $query->where(function ($q) {
                    // Status pending
                    $q->where('status', StatusEnum::EXPENSE_PENDING)
                        // OU tenha pagamento parcial
                        ->orWhereExists(function ($sub) {
                            $sub->selectRaw('SUM(expense_payments.value)')
                                ->from('expense_payments')
                                ->whereColumn('expense_payments.expense_id', 'expenses.id')
                                ->havingRaw('SUM(expense_payments.value) > 0 AND SUM(expense_payments.value) < expenses.value');
                        });
                });
            } else {
                $query->where('status', $status);
            }
        }

        // Filter by type
        if ($type) {
            $query->where('type', $type);
        }

        // Filter by date range
        if ($dateStart && $dateEnd) {
            $query->whereBetween('payment_limit_date', [$dateStart, $dateEnd]);
        }

        // Clone query AFTER filters for statistics
        $statsQuery = clone $query;

        $orderedQuery = $query->orderBy('payment_limit_date', 'desc');

        // Se perPage é 0 ou negativo, retorna todos os registros sem paginação
        if ($filters['perPage'] <= 0) {
            $expensesCollection = $orderedQuery->get();

            $expensesData = [
                'data' => collect($expensesCollection)->map(function ($expense) {
                    $paidValue = $expense->payments->sum('value');
                    
                    // Determine status_label: calculates 'partial' if partially paid
                    $statusLabel = $expense->status;
                    if ($statusLabel === StatusEnum::EXPENSE_PENDING && $paidValue > 0.01 && $paidValue < $expense->value) {
                        $statusLabel = 'partial';
                    }
                    
                    return [
                        'id' => $expense->id,
                        'name' => $expense->name,
                        'type' => $expense->type,
                        'status' => $expense->status,
                        'status_label' => $statusLabel,
                        'payment_limit_date' => $expense->payment_limit_date,
                        'payment_limit_date_formatted' => $expense->payment_limit_date 
                            ? \Carbon\Carbon::parse($expense->payment_limit_date)->format('d/m/Y') 
                            : null,
                        'value' => $expense->value,
                        'value_formatted' => 'R$ ' . number_format($expense->value, 2, ',', '.'),
                        'is_overdue' => $expense->status === StatusEnum::EXPENSE_PENDING && $expense->payment_limit_date < now(),
                        'category' => $expense->category ? [
                            'id' => $expense->category->id,
                            'name' => $expense->category->name,
                        ] : null,
                        'user' => $expense->user,
                        'company' => $expense->company,
                        'file_url' => $expense->file_path ? asset('storage/' . $expense->file_path) : null,
                    ];
                })->toArray(),
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $expensesCollection->count(),
                    'total' => $expensesCollection->count(),
                    'from' => 1,
                    'to' => $expensesCollection->count(),
                ],
            ];
        } else {
            $expenses = $orderedQuery->paginate($perPage, ['*'], 'page', $page);

            // Format expenses data
            $expensesData = [
                'data' => collect($expenses->items())->map(function ($expense) {
                    $paidValue = $expense->payments->sum('value');
                    
                    // Determine status_label: calculates 'partial' if partially paid
                    $statusLabel = $expense->status;
                    if ($statusLabel === StatusEnum::EXPENSE_PENDING && $paidValue > 0.01 && $paidValue < $expense->value) {
                        $statusLabel = 'partial';
                    }
                    
                    return [
                        'id' => $expense->id,
                        'name' => $expense->name,
                        'type' => $expense->type,
                        'status' => $expense->status,
                        'status_label' => $statusLabel,
                        'payment_limit_date' => $expense->payment_limit_date,
                        'payment_limit_date_formatted' => $expense->payment_limit_date 
                            ? \Carbon\Carbon::parse($expense->payment_limit_date)->format('d/m/Y') 
                            : null,
                        'value' => $expense->value,
                        'value_formatted' => 'R$ ' . number_format($expense->value, 2, ',', '.'),
                        'is_overdue' => $expense->status === StatusEnum::EXPENSE_PENDING && $expense->payment_limit_date < now(),
                        'category' => $expense->category ? [
                            'id' => $expense->category->id,
                            'name' => $expense->category->name,
                        ] : null,
                        'user' => $expense->user,
                        'company' => $expense->company,
                        'file_url' => $expense->file_path ? asset('storage/' . $expense->file_path) : null,
                    ];
                })->toArray(),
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

        // Calculate statistics based on filters
        $allExpenses = $statsQuery->get();
        $statistics = [
            'total' => $allExpenses->count(),
            'pending' => $allExpenses->filter(fn($exp) => $exp->status === StatusEnum::EXPENSE_PENDING)->count(),
            'paid' => $allExpenses->filter(fn($exp) => $exp->status === StatusEnum::EXPENSE_PAID)->count(),
            'overdue' => $allExpenses->filter(fn($exp) => $exp->status === StatusEnum::EXPENSE_PENDING && $exp->payment_limit_date < now())->count(),
            'total_value' => $allExpenses->sum('value'),
            'pending_value' => $allExpenses->filter(fn($exp) => $exp->status === StatusEnum::EXPENSE_PENDING)->sum('value'),
            'paid_value' => $allExpenses->filter(fn($exp) => $exp->status === StatusEnum::EXPENSE_PAID)->sum('value'),
        ];

        return Inertia::render('admin/company/expenses', [
            'company' => $company,
            'expenses' => $expensesData,
            'statistics' => $statistics,
            'filters' => $filters,
        ]);
    }

    /**
     * View company estimates
     */
    public function estimates(Request $request, Company $company)
    {
        $request->validate([
            'q' => 'nullable|string|max:255',
            'status' => 'nullable|string',
            'type' => 'nullable|string',
            'dateStart' => 'nullable|date',
            'dateEnd' => 'nullable|date',
            'perPage' => 'nullable|integer|in:0,10,25,50,100,1000',
        ]);

        $filters = [
            'q' => $request->input('q'),
            'status' => $request->input('status'),
            'type' => $request->input('type'),
            'dateStart' => $request->input('dateStart'),
            'dateEnd' => $request->input('dateEnd'),
            'perPage' => (int) $request->input('perPage', 25),
        ];

        $query = $company->estimates()->with(['estimateItems', 'company']);

        // Search by id, hash, or note
        if ($filters['q']) {
            $q = $filters['q'];
            $query->where(function ($qb) use ($q) {
                $qb->where('id', 'like', "%{$q}%")
                    ->orWhere('hash', 'like', "%{$q}%")
                    ->orWhere('client_note', 'like', "%{$q}%")
                    ->orWhere('admin_note', 'like', "%{$q}%");
            });
        }

        // Filter by status
        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }

        // Filter by type
        if ($filters['type']) {
            $query->where('type', $filters['type']);
        }

        // Filter by date range
        if ($filters['dateStart'] && $filters['dateEnd']) {
            $query->whereBetween('duedate', [$filters['dateStart'], $filters['dateEnd']]);
        }

        // Clone query AFTER filters for statistics
        $statsQuery = clone $query;

        $orderedQuery = $query->orderBy('duedate', 'desc');

        // Se perPage é 0 ou negativo, retorna todos os registros sem paginação
        if ($filters['perPage'] <= 0) {
            $estimatesCollection = $orderedQuery->get();

            $estimatesData = [
                'data' => collect($estimatesCollection)->map(function ($estimate) {
                    return [
                        'id' => $estimate->id,
                        'hash' => $estimate->hash,
                        'type' => $estimate->type,
                        'status' => $estimate->status,
                        'status_label' => $estimate->status,
                        'date' => $estimate->created_at,
                        'duedate' => $estimate->duedate,
                        'duedate_formatted' => $estimate->duedate 
                            ? \Carbon\Carbon::parse($estimate->duedate)->format('d/m/Y') 
                            : null,
                        'total' => $estimate->total,
                        'total_formatted' => 'R$ ' . number_format($estimate->total, 2, ',', '.'),
                        'client_note' => $estimate->client_note,
                        'admin_note' => $estimate->admin_note,
                    ];
                }),
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $estimatesCollection->count(),
                    'total' => $estimatesCollection->count(),
                    'from' => 1,
                    'to' => $estimatesCollection->count(),
                ],
            ];
        } else {
            $paginatedEstimates = $orderedQuery->paginate($filters['perPage'], ['*'], 'page', max(1, (int) $request->input('page', 1)));

            $estimatesData = [
                'data' => collect($paginatedEstimates->items())->map(function ($estimate) {
                    return [
                        'id' => $estimate->id,
                        'hash' => $estimate->hash,
                        'type' => $estimate->type,
                        'status' => $estimate->status,
                        'status_label' => $estimate->status,
                        'date' => $estimate->created_at,
                        'duedate' => $estimate->duedate,
                        'duedate_formatted' => $estimate->duedate 
                            ? \Carbon\Carbon::parse($estimate->duedate)->format('d/m/Y') 
                            : null,
                        'total' => $estimate->total,
                        'total_formatted' => 'R$ ' . number_format($estimate->total, 2, ',', '.'),
                        'client_note' => $estimate->client_note,
                        'admin_note' => $estimate->admin_note,
                    ];
                }),
                'meta' => [
                    'current_page' => $paginatedEstimates->currentPage(),
                    'last_page' => $paginatedEstimates->lastPage(),
                    'per_page' => $paginatedEstimates->perPage(),
                    'total' => $paginatedEstimates->total(),
                    'from' => $paginatedEstimates->firstItem() ?? 0,
                    'to' => $paginatedEstimates->lastItem() ?? 0,
                ],
            ];
        }

        // Calculate statistics
        $allEstimates = $statsQuery->get();
        $statistics = [
            'total' => $allEstimates->count(),
            'pending' => $allEstimates->filter(fn($est) => $est->status === 'pending')->count(),
            'approved' => $allEstimates->filter(fn($est) => $est->status === 'accepted')->count(),
            'rejected' => $allEstimates->filter(fn($est) => $est->status === 'rejected')->count(),
            'total_value' => $allEstimates->sum('total'),
            'pending_value' => $allEstimates->filter(fn($est) => $est->status === 'pending')->sum('total'),
            'approved_value' => $allEstimates->filter(fn($est) => $est->status === 'accepted')->sum('total'),
        ];

        return Inertia::render('admin/company/estimates', [
            'company' => $company,
            'estimates' => $estimatesData,
            'statistics' => $statistics,
            'filters' => $filters,
        ]);
    }

    private function buildCompanyInvoicesQuery(Company $company, array $filters)
    {
        $query = $company->invoices();

        // Search by id, hash, number or description
        if ($filters['q']) {
            $q = $filters['q'];
            $query->where(function ($qb) use ($q) {
                $qb->where('id', 'like', "%{$q}%")
                    ->orWhere('hash', 'like', "%{$q}%")
                    ->orWhere('clientnote', 'like', "%{$q}%")
                    ->orWhere('adminnote', 'like', "%{$q}%");
            });
        }

        // Filter by status
        if ($filters['status']) {
            $status = $filters['status'];
            if ($status === 'atrasado') {
                $query->where('status', StatusEnum::INVOICE_PENDING)
                    ->where('duedate', '<', now());
            } elseif ($status === 'partial' || $status === 'parcial') {
                // Faturas com pagamentos parciais
                $query->whereExists(function ($sub) {
                    $sub->selectRaw('SUM(invoice_payments.value)')
                        ->from('invoice_payments')
                        ->whereColumn('invoice_payments.invoice_id', 'invoices.id')
                        ->havingRaw('SUM(invoice_payments.value) > 0 AND SUM(invoice_payments.value) < invoices.total');
                });
            } elseif ($status === 'pending' || $status === 'pendente') {
                // Pendente: inclui tanto pendentes quanto parciais
                $query->where(function ($q) {
                    $q->where('status', StatusEnum::INVOICE_PENDING)
                        ->orWhereExists(function ($sub) {
                            $sub->selectRaw('SUM(invoice_payments.value)')
                                ->from('invoice_payments')
                                ->whereColumn('invoice_payments.invoice_id', 'invoices.id')
                                ->havingRaw('SUM(invoice_payments.value) > 0 AND SUM(invoice_payments.value) < invoices.total');
                        });
                });
            } else {
                $query->where('status', $status);
            }
        }

        // Filter by type
        if ($filters['type']) {
            $query->where('type', $filters['type']);
        }

        // Filter by date range
        if ($filters['dateStart'] && $filters['dateEnd']) {
            $query->whereBetween('duedate', [$filters['dateStart'], $filters['dateEnd']]);
        }

        return $query;
    }

    /**
     * View company invoices
     */
    public function invoices(Request $request, Company $company)
    {
        $request->validate([
            'q' => 'nullable|string|max:255',
            'status' => 'nullable|string',
            'type' => 'nullable|string',
            'dateStart' => 'nullable|date',
            'dateEnd' => 'nullable|date',
            'perPage' => 'nullable|integer|in:0,10,25,50,100,1000',
        ]);

        $filters = [
            'q' => $request->input('q'),
            'status' => $request->input('status'),
            'type' => $request->input('type'),
            'dateStart' => $request->input('dateStart'),
            'dateEnd' => $request->input('dateEnd'),
            'perPage' => (int) $request->input('perPage', 25),
        ];

        // Build query with filters - use same relationships as InvoiceController
        $query = $this->buildCompanyInvoicesQuery($company, $filters);
        $orderedQuery = $query->with(['payments', 'asaas', 'company', 'lead'])->orderBy('created_at', 'desc');

        // Se perPage é 0 ou negativo, retorna todos os registros sem paginação
        if ($filters['perPage'] <= 0) {
            $invoicesCollection = $orderedQuery->get();
            
            // Map invoices to add calculated status_label (same as InvoiceController)
            $invoicesCollection = $invoicesCollection->map(function ($invoice) {
                $paidValue = $invoice->payments ? $invoice->payments->sum('value') : 0;
                
                // Determine status_label: calculates 'partial' if partially paid
                $statusLabel = $invoice->status;
                if ($statusLabel === StatusEnum::INVOICE_PENDING && $paidValue > 0.01 && $paidValue < $invoice->total) {
                    $statusLabel = 'partial';
                }
                
                $invoice->status_label = $statusLabel;
                return $invoice;
            });

            $invoices = [
                'data' => $invoicesCollection->toArray(),
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $invoicesCollection->count(),
                    'total' => $invoicesCollection->count(),
                    'from' => 1,
                    'to' => $invoicesCollection->count(),
                ],
            ];
        } else {
            $invoices = $orderedQuery->paginate($filters['perPage'], ['*'], 'page', max(1, (int) $request->input('page', 1)));
            
            // Map invoices to add calculated status_label (same as InvoiceController)
            $invoices->getCollection()->transform(function ($invoice) {
                $paidValue = $invoice->payments ? $invoice->payments->sum('value') : 0;
                
                // Determine status_label: calculates 'partial' if partially paid
                $statusLabel = $invoice->status;
                if ($statusLabel === StatusEnum::INVOICE_PENDING && $paidValue > 0.01 && $paidValue < $invoice->total) {
                    $statusLabel = 'partial';
                }
                
                $invoice->status_label = $statusLabel;
                return $invoice;
            });
        }

        // Calculate statistics using the same filters
        try {
            $statsQuery = $this->buildCompanyInvoicesQuery($company, $filters);
            
            // Get total count
            $total = (clone $statsQuery)->count();
            
            // Get stats by status using database queries
            $pending = (clone $statsQuery)->where('status', StatusEnum::INVOICE_PENDING)->count();
            $paid = (clone $statsQuery)->where('status', StatusEnum::INVOICE_PAID)->count();
            $cancelled = (clone $statsQuery)->where('status', StatusEnum::INVOICE_CANCELED)->count();
            
            // Get overdue and sum calculations
            $overdue = (clone $statsQuery)->where('status', StatusEnum::INVOICE_PENDING)->where('duedate', '<', now())->count();
            $totalValue = (clone $statsQuery)->sum('total');
            $pendingValue = (clone $statsQuery)->where('status', StatusEnum::INVOICE_PENDING)->sum('total');
            $paidValue = (clone $statsQuery)->where('status', StatusEnum::INVOICE_PAID)->sum('total');
            
            $statistics = [
                'total' => $total,
                'pending' => $pending,
                'paid' => $paid,
                'cancelled' => $cancelled,
                'overdue' => $overdue,
                'total_value' => $totalValue,
                'pending_value' => $pendingValue,
                'paid_value' => $paidValue,
            ];
        } catch (\Exception $e) {
            // Fallback if statistics calculation fails
            $statistics = [
                'total' => 0,
                'pending' => 0,
                'paid' => 0,
                'cancelled' => 0,
                'overdue' => 0,
                'total_value' => 0,
                'pending_value' => 0,
                'paid_value' => 0,
            ];
        }

        return Inertia::render('admin/company/invoices', [
            'company' => $company,
            'invoices' => $invoices,
            'statistics' => $statistics,
            'filters' => $filters,
        ]);
    }

    /**
     * View company active subscriptions (master infinite recurrence invoices)
     */
    public function subscriptions(Request $request, Company $company)
    {
        // Get only master invoices (active subscriptions) that don't have canceled children
        $subscriptions = $company->invoices()
            ->where('type', 'Assinatura')
            ->where('status', '!=', 'canceled')
            ->whereNull('parent_invoice_id')  // Only masters
            ->whereDoesntHave('childInvoices', function ($query) {
                $query->where('status', 'canceled');
            })
            ->with(['payments', 'asaas', 'childInvoices.payments'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Format subscription data
        $subscriptionsData = collect($subscriptions)->map(function ($invoice) {
            // Get the last child invoice and calculate next duedate
            $nextChildDuedate = null;
            $lastChild = null;
            
            if ($invoice->childInvoices && $invoice->childInvoices->count() > 0) {
                // Get the last child invoice by duedate
                $lastChild = $invoice->childInvoices->sortBy('duedate')->last();
                
                if ($lastChild) {
                    // Check if last child is paid
                    $lastChildPaidValue = $lastChild->payments->sum('value');
                    $lastChildIsPaid = $lastChildPaidValue >= $lastChild->total;
                    
                    if ($lastChildIsPaid) {
                        // If last child is paid, calculate next duedate based on recurrence period
                        $date = \Carbon\Carbon::parse($lastChild->duedate);
                        
                        switch ($invoice->recurrence_period) {
                            case 'daily':
                                $nextChildDuedate = $date->addDay();
                                break;
                            case 'weekly':
                                $nextChildDuedate = $date->addWeek();
                                break;
                            case 'monthly':
                                $nextChildDuedate = $date->addMonth();
                                break;
                            case 'quarterly':
                                $nextChildDuedate = $date->addMonths(3);
                                break;
                            case 'semi-annual':
                                $nextChildDuedate = $date->addMonths(6);
                                break;
                            case 'annual':
                            case 'yearly':
                                $nextChildDuedate = $date->addYear();
                                break;
                            default:
                                $nextChildDuedate = $date->addMonth();
                        }
                    } else {
                        // If last child is NOT paid, use its duedate
                        $nextChildDuedate = $lastChild->duedate;
                    }
                }
            }
            
            $nextChildDuedateFormatted = $nextChildDuedate 
                ? \Carbon\Carbon::parse($nextChildDuedate)->format('d/m/Y')
                : null;
            
            // Check if ALL child invoices are paid
            $allChildrenPaid = true;
            if ($invoice->childInvoices && $invoice->childInvoices->count() > 0) {
                foreach ($invoice->childInvoices as $child) {
                    $paidValue = $child->payments->sum('value');
                    if ($paidValue < $child->total) {
                        $allChildrenPaid = false;
                        break;
                    }
                }
            }
            
            // Status: if not all children are paid, status is pending
            $effectiveStatus = $invoice->status;
            if ($invoice->status === StatusEnum::INVOICE_PAID && !$allChildrenPaid) {
                $effectiveStatus = StatusEnum::INVOICE_PENDING;
            }
            
            $balance = $invoice->total - $invoice->payments->sum('value');
            $paidValue = $invoice->payments->sum('value');
            
            return [
                'id' => $invoice->id,
                'hash' => $invoice->hash,
                'type' => $invoice->type,
                'status' => $effectiveStatus,
                'date' => $invoice->created_at ? $invoice->created_at->toDateTimeString() : null,
                'duedate' => $invoice->duedate,
                'duedate_formatted' => $invoice->duedate 
                    ? \Carbon\Carbon::parse($invoice->duedate)->format('d/m/Y') 
                    : null,
                'next_child_duedate_formatted' => $nextChildDuedateFormatted,
                'total' => $invoice->total,
                'total_formatted' => 'R$ ' . number_format($invoice->total, 2, ',', '.'),
                'balance' => $balance,
                'balance_formatted' => 'R$ ' . number_format($balance, 2, ',', '.'),
                'paid_value' => $paidValue,
                'paid_value_formatted' => 'R$ ' . number_format($paidValue, 2, ',', '.'),
                'is_overdue' => $effectiveStatus === StatusEnum::INVOICE_PENDING && ($invoice->duedate ? \Carbon\Carbon::parse($invoice->duedate)->isPast() : false),
                'asaas_status' => $invoice->asaas?->first()?->status ?? null,
                'asaas_url' => $invoice->asaas?->first()?->asaas_invoice_url ?? null,
                'client_note' => $invoice->clientnote,
                'admin_note' => $invoice->adminnote,
                'recurrence_period' => $invoice->recurrence_period,
                'total_cycles' => $invoice->total_cycles,
                'child_count' => $invoice->childInvoices?->count() ?? 0,
            ];
        });

        // Calculate statistics
        $statistics = [
            'total' => $subscriptionsData->count(),
            'active' => $subscriptionsData->filter(function ($sub) {
                return $sub['status'] !== StatusEnum::INVOICE_CANCELED;
            })->count(),
            'pending' => $subscriptionsData->filter(function ($sub) {
                return $sub['status'] === StatusEnum::INVOICE_PENDING;
            })->count(),
            'paid' => $subscriptionsData->filter(function ($sub) {
                return $sub['status'] === StatusEnum::INVOICE_PAID;
            })->count(),
            'total_value' => $subscriptionsData->sum(function ($sub) {
                return $sub['total'];
            }),
            'pending_value' => $subscriptionsData->filter(function ($sub) {
                return $sub['status'] === StatusEnum::INVOICE_PENDING;
            })->sum(function ($sub) {
                return $sub['total'];
            }),
            'paid_value' => $subscriptionsData->filter(function ($sub) {
                return $sub['status'] === StatusEnum::INVOICE_PAID;
            })->sum(function ($sub) {
                return $sub['total'];
            }),
        ];

        return Inertia::render('admin/company/subscriptions', [
            'company' => $company,
            'subscriptions' => $subscriptionsData,
            'statistics' => $statistics,
        ]);
    }

    /**
     * Calculate next duedate based on recurrence period
     */
    private function calculateNextDuedate($currentDate, $period)
    {
        $date = \Carbon\Carbon::parse($currentDate);
        
        switch ($period) {
            case 'daily':
                return $date->addDay();
            case 'weekly':
                return $date->addWeek();
            case 'monthly':
                return $date->addMonth();
            case 'quarterly':
                return $date->addMonths(3);
            case 'semi-annual':
                return $date->addMonths(6);
            case 'annual':
            case 'yearly':
                return $date->addYear();
            default:
                return $date->addMonth(); // Default to monthly
        }
    }

    public function update(Request $request, Company $company)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            // Document required: only digits, either 11 (CPF) or 14 (CNPJ)
            'document' => ['required', 'string', 'max:20', 'regex:/^(\d{11}|\d{14})$/'],
            'email' => "nullable|email|max:150|unique:companies,email,{$company->id}",
            'phone' => "nullable|string|max:20|unique:companies,phone,{$company->id}",
            'website' => 'nullable|string|max:255',
            'niche' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:50',
            'state' => 'nullable|string|max:50',
            'city' => 'nullable|string|max:100',
            'status' => 'nullable|boolean',
        ]);

        $company->fill($data);
        $company->status = $data['status'] ?? $company->status;
        $company->save();

        return back()->with(['company' => $company]);
    }

    public function toggle(Request $request, Company $company)
    {
        $requested = $request->input('status');
        if ($requested !== null) {
            $company->status = (int) $requested;
        } else {
            $company->status = $company->status ? 0 : 1;
        }

        $company->save();

        return response()->json(['success' => true, 'status' => $company->status]);
    }

    /**
     * View company reminders
     */
    public function reminders(Company $company)
    {
        $reminders = $company->reminders()->orderBy('reminder_datetime', 'desc')->get();
        
        return Inertia::render('admin/company/reminders', [
            'company' => $company,
            'reminders' => $reminders,
        ]);
    }

    /**
     * Store a new reminder for the company
     */
    public function storeReminder(Request $request, Company $company)
    {
        // 🔐 PROTEÇÃO CONTRA DUPLICIDADE: Validar idempotency_key
        $idempotency_key = $request->input('idempotency_key');
        if ($idempotency_key) {
            $cache_key = "company_reminder_create_{$company->id}_{$idempotency_key}";
            if (\Illuminate\Support\Facades\Cache::has($cache_key)) {
                // Solicitação duplicada - retorna sucesso para parecer normal
                $reminders = $company->reminders()->orderBy('reminder_datetime', 'desc')->get();
                return Inertia::render('admin/company/reminders', [
                    'company' => $company,
                    'reminders' => $reminders,
                ]);
            }
            // Marca como processado por 1 hora
            \Illuminate\Support\Facades\Cache::put($cache_key, true, 3600);
        }

        $validated = $request->validate([
            'description' => 'required|string|max:1000',
            'reminder_datetime' => 'required|date_format:Y-m-d\TH:i',
            'sent' => 'boolean',
        ]);

        $company->reminders()->create([
            'description' => $validated['description'],
            'reminder_datetime' => $validated['reminder_datetime'],
            'sent' => $validated['sent'] ?? false,
            'user_id' => auth()->id(),
        ]);

        // Retornar com os reminders atualizados
        $reminders = $company->reminders()->orderBy('reminder_datetime', 'desc')->get();
        return Inertia::render('admin/company/reminders', [
            'company' => $company,
            'reminders' => $reminders,
        ]);
    }

    /**
     * View company notes
     */
    public function notes(Company $company)
    {
        $notes = $company->notes()->with('task')->orderBy('created_at', 'desc')->get();
        
        return Inertia::render('admin/company/notes', [
            'company' => $company,
            'notes' => $notes,
        ]);
    }

    /**
     * Store a new note for the company
     */
    public function storeNote(Request $request, Company $company)
    {
        // 🔐 PROTEÇÃO CONTRA DUPLICIDADE: Validar idempotency_key
        $idempotency_key = $request->input('idempotency_key');
        if ($idempotency_key) {
            $cache_key = "company_note_create_{$company->id}_{$idempotency_key}";
            if (\Illuminate\Support\Facades\Cache::has($cache_key)) {
                // Solicitação duplicada - retorna sucesso para parecer normal
                $notes = $company->notes()->with('task')->orderBy('created_at', 'desc')->get();
                return Inertia::render('admin/company/notes', [
                    'company' => $company,
                    'notes' => $notes,
                ]);
            }
            // Marca como processado por 1 hora
            \Illuminate\Support\Facades\Cache::put($cache_key, true, 3600);
        }

        $validated = $request->validate([
            'description' => 'required|string|max:5000',
            'task_id' => 'nullable|exists:tasks,id',
        ]);

        $company->notes()->create([
            'description' => $validated['description'],
            'task_id' => $validated['task_id'] ?? null,
            'user_id' => auth()->id(),
        ]);

        // Retornar com as notas atualizadas
        $notes = $company->notes()->with('task')->orderBy('created_at', 'desc')->get();
        return Inertia::render('admin/company/notes', [
            'company' => $company,
            'notes' => $notes,
        ]);
    }
}

