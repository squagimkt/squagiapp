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

        return Inertia::render('admin/company/listcompany', [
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
            'nicho' => 'nullable|string|max:100',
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

    public function update(Request $request, Company $company)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'document' => 'nullable|string|max:20',
            'email' => "nullable|email|max:150|unique:companies,email,{$company->id}",
            'phone' => "nullable|string|max:20|unique:companies,phone,{$company->id}",
            'website' => 'nullable|string|max:255',
            'nicho' => 'nullable|string|max:100',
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

