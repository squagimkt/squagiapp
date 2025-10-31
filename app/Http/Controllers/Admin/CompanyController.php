<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Company;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $q = trim($request->input('q', ''));
        $page = max(1, (int) $request->input('page', 1));
        $perPage = max(1, (int) $request->input('perPage', 10));

        $query = Company::query();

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

        $companies = $query->paginate($perPage, ['*'], 'page', $page);

        // Se for requisição JSON (AJAX), retorna JSON puro
        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'data' => $companies->items(),
                'meta' => [
                    'current_page' => $companies->currentPage(),
                    'last_page' => $companies->lastPage(),
                    'per_page' => $companies->perPage(),
                    'total' => $companies->total(),
                    'from' => $companies->firstItem() ?? 0,
                    'to' => $companies->lastItem() ?? 0,
                ],
            ]);
        }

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

        return Inertia::render('admin/company/index', [
            'companies' => $companiesData,
            'filters' => [
                'q' => $q,
                'perPage' => $perPage,
            ],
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
            'document' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:150|unique:companies,email',
            'phone' => 'nullable|string|max:20|unique:companies,phone',
            'website' => 'nullable|string|max:255',
            'niche' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:50',
            'state' => 'nullable|string|max:50',
            'city' => 'nullable|string|max:100',
            'status' => 'nullable|boolean',
        ]);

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
        $q = trim($request->input('q', ''));
        $status = $request->input('status', '');
        $type = $request->input('type', '');
        $dateStart = $request->input('dateStart', '');
        $dateEnd = $request->input('dateEnd', '');
        $page = max(1, (int) $request->input('page', 1));
        $perPage = max(1, (int) $request->input('perPage', 10));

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
                $query->where('status', 'pendente')
                    ->where('payment_limit_date', '<', now());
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

        $query->orderBy('payment_limit_date', 'desc');

        $expenses = $query->paginate($perPage, ['*'], 'page', $page);

        // Calculate statistics based on filters
        $allExpenses = $statsQuery->get();
        $statistics = [
            'total' => $allExpenses->count(),
            'pending' => $allExpenses->where('status', 'pendente')->count(),
            'paid' => $allExpenses->where('status', 'pago')->count(),
            'overdue' => $allExpenses->where('status', 'pendente')->where('payment_limit_date', '<', now())->count(),
            'total_value' => $allExpenses->sum('value'),
            'pending_value' => $allExpenses->where('status', 'pendente')->sum('value'),
            'paid_value' => $allExpenses->where('status', 'pago')->sum('value'),
        ];

        // Format expenses data
        $expensesData = [
            'data' => collect($expenses->items())->map(function ($expense) {
                return [
                    'id' => $expense->id,
                    'name' => $expense->name,
                    'type' => $expense->type,
                    'status' => $expense->status,
                    'payment_limit_date' => $expense->payment_limit_date,
                    'payment_limit_date_formatted' => $expense->payment_limit_date 
                        ? \Carbon\Carbon::parse($expense->payment_limit_date)->format('d/m/Y') 
                        : null,
                    'value' => $expense->value,
                    'value_formatted' => 'R$ ' . number_format($expense->value, 2, ',', '.'),
                    'is_overdue' => $expense->status === 'pendente' && $expense->payment_limit_date < now(),
                    'category' => $expense->category ? [
                        'id' => $expense->category->id,
                        'name' => $expense->category->name,
                    ] : null,
                    'user' => $expense->user,
                    'company' => $expense->company,
                    'file_url' => $expense->file_path ? asset('storage/' . $expense->file_path) : null,
                ];
            }),
            'meta' => [
                'current_page' => $expenses->currentPage(),
                'last_page' => $expenses->lastPage(),
                'per_page' => $expenses->perPage(),
                'total' => $expenses->total(),
                'from' => $expenses->firstItem() ?? 0,
                'to' => $expenses->lastItem() ?? 0,
            ],
        ];

        return Inertia::render('admin/company/expenses', [
            'company' => $company,
            'expenses' => $expensesData,
            'statistics' => $statistics,
            'filters' => [
                'q' => $q,
                'status' => $status,
                'type' => $type,
                'dateStart' => $dateStart,
                'dateEnd' => $dateEnd,
                'perPage' => $perPage,
            ],
        ]);
    }

    public function update(Request $request, Company $company)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'document' => 'nullable|string|max:20',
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
}

