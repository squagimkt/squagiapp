<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Models\CompanyUser;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CompanyUserController extends Controller
{
    public function index(Company $company)
    {
        $users = CompanyUser::with('user')
            ->where('company_id', $company->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return Inertia::render('admin/company/users/list', [
            'company' => $company,
            'users' => $users
        ]);
    }

    /**
     * API: return companies linked to a given user as JSON
     */
    public function apiCompaniesByUser(Request $request, User $user)
    {
        $q = trim($request->input('q', ''));
        $page = max(1, (int) $request->input('page', 1));
        $perPage = max(1, (int) $request->input('perPage', 10));

        $query = CompanyUser::with('company')
            ->where('user_id', $user->id)
            ->where('status', true);

        if ($q) {
            $query->whereHas('company', function ($c) use ($q) {
                $c->where('name', 'like', "%{$q}%");
            });
        }

        $p = $query->orderBy('created_at', 'desc')->paginate($perPage, ['*'], 'page', $page);

        $items = array_map(function ($cu) {
            return [
                'id' => $cu->id, // company_user id
                'role' => $cu->role,
                'company' => [
                    'id' => $cu->company->id,
                    'name' => $cu->company->name,
                ],
                'created_at' => $cu->created_at->toDateTimeString(),
            ];
        }, $p->items());

        return response()->json([
            'data' => $items,
            'meta' => [
                'current_page' => $p->currentPage(),
                'last_page' => $p->lastPage(),
                'per_page' => $p->perPage(),
                'total' => $p->total(),
                'from' => $p->firstItem() ?? 0,
                'to' => $p->lastItem() ?? 0,
            ],
        ]);
    }

    /**
     * API: return company users as JSON (for dynamic team panel)
     */
    public function apiList(Request $request, Company $company)
    {
        $q = trim($request->input('q', ''));
        $page = max(1, (int) $request->input('page', 1));
        $perPage = max(1, (int) $request->input('perPage', 10));

        $query = CompanyUser::with('user')
            ->where('company_id', $company->id)
            ->where('status', true);

        if ($q) {
            $query->whereHas('user', function ($u) use ($q) {
                $u->where('first_name', 'like', "%{$q}%")
                  ->orWhere('last_name', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%");
            });
        }

        $p = $query->orderBy('created_at', 'desc')->paginate($perPage, ['*'], 'page', $page);

        // Map results returning company_user id and nested user
        $items = array_map(function ($cu) {
            return [
                'id' => $cu->id,
                'role' => $cu->role,
                'user' => [
                    'id' => $cu->user->id,
                    'name' => ($cu->user->first_name ?? '') . ' ' . ($cu->user->last_name ?? ''),
                    'email' => $cu->user->email,
                    'phone' => $cu->user->phone,
                    // expose user's role so frontend can reliably detect admin/colab
                    'role' => $cu->user->role ?? null,
                ],
                'created_at' => $cu->created_at->toDateTimeString(),
            ];
        }, $p->items());

        return response()->json([
            'data' => $items,
            'meta' => [
                'current_page' => $p->currentPage(),
                'last_page' => $p->lastPage(),
                'per_page' => $p->perPage(),
                'total' => $p->total(),
                'from' => $p->firstItem() ?? 0,
                'to' => $p->lastItem() ?? 0,
            ],
        ]);
    }

    public function create(Company $company)
    {
        // Lista de usuários que ainda não estão vinculados à empresa
        $availableUsers = User::whereNotIn('id', function($query) use ($company) {
            $query->select('user_id')
                ->from('company_users')
                ->where('company_id', $company->id)
                ->where('status', true);
        })->get();

        return Inertia::render('admin/company/users/create', [
            'company' => $company,
            'availableUsers' => $availableUsers
        ]);
    }

    public function store(Request $request, Company $company)
    {
        $validated = $request->validate([
            'user_id' => [
                'required',
                Rule::unique('company_users')->where(function ($query) use ($company) {
                    return $query->where('company_id', $company->id)
                                ->where('status', true);
                }),
            ],
            // Accept 'member' as the frontend value for collaborator
            'role' => ['required', Rule::in(['owner', 'member'])],
        ], [
            'user_id.required' => 'O usuário é obrigatório',
            'user_id.unique' => 'Este usuário já está vinculado à empresa',
            'role.required' => 'O papel é obrigatório',
            'role.in' => 'O papel deve ser proprietário ou membro'
        ]);

        // Verifica se o usuário já existiu nesta empresa (status = false)
        $existingUser = CompanyUser::where('company_id', $company->id)
            ->where('user_id', $validated['user_id'])
            ->where('status', false)
            ->first();

        if ($existingUser) {
            // Reativa o usuário
            $existingUser->update([
                'status' => true,
                'role' => $validated['role']
            ]);
        } else {
            // Cria novo vínculo
            CompanyUser::create([
                'company_id' => $company->id,
                'user_id' => $validated['user_id'],
                'role' => $validated['role'],
                'status' => true
            ]);
        }

        return redirect()->route('admin.companies.users.index', $company)
            ->with('success', 'Usuário vinculado com sucesso');
    }

    public function edit(Company $company, CompanyUser $user)
    {
        return Inertia::render('admin/company/users/edit', [
            'company' => $company,
            'companyUser' => $user->load('user')
        ]);
    }

    public function update(Request $request, Company $company, CompanyUser $user)
    {
        $validated = $request->validate([
            // Accept 'member' as the frontend value for collaborator
            'role' => ['required', Rule::in(['owner', 'member'])],
        ], [
            'role.required' => 'O papel é obrigatório',
            'role.in' => 'O papel deve ser proprietário ou membro'
        ]);

        $user->update($validated);
        
        // If this is an AJAX/fetch request, return JSON so frontend can handle it
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Usuário atualizado com sucesso']);
        }

        return redirect()->route('admin.companies.users.index', $company)
            ->with('success', 'Usuário atualizado com sucesso');
    }

    public function destroy(Company $company, CompanyUser $user)
    {
        // Não remove o registro, apenas marca como inativo
        $user->update(['status' => false]);
        
        // Return JSON for AJAX requests
        if (request()->expectsJson()) {
            return response()->json(['message' => 'Usuário desvinculado com sucesso']);
        }

        return redirect()->route('admin.companies.users.index', $company)
            ->with('success', 'Usuário desvinculado com sucesso');
    }

    public function search(Request $request)
    {
        $query = $request->get('q', '');
        
        \Log::info('Searching users with query: ' . $query);
        
        if (empty($query)) {
            return response()->json([]);
        }

        $users = User::query()
        ->where(function($q) use ($query) {
            $q->where('first_name', 'like', "%{$query}%")
              ->orWhere('last_name', 'like', "%{$query}%")
              ->orWhere('email', 'like', "%{$query}%");
        })
        ->where('role', 'user') // Apenas usuários com role 'user'
        ->where('status', true) // Apenas usuários ativos
        ->select(['id', 'first_name', 'last_name', 'email'])
        ->orderBy('first_name')
        ->orderBy('last_name')
        ->take(10);

        \Log::info('SQL Query: ' . $users->toSql());
        \Log::info('SQL Bindings: ' . json_encode($users->getBindings()));

        $results = $users->get();
        \Log::info('Results count: ' . $results->count());

        return response()->json($results);

        return response()->json($users);
    }

    public function searchCompanies(Request $request)
    {
        $query = $request->get('q', '');
        
        if (empty($query)) {
            return response()->json([]);
        }

        $companies = Company::where('name', 'like', "%{$query}%")
            ->select(['id', 'name'])
            ->orderBy('name')
            ->take(10)
            ->get();

        return response()->json($companies);
    }

    public function quickLink(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'company_id' => 'required|exists:companies,id',
            // Accept 'member' as the frontend value for collaborator
            'role' => ['required', Rule::in(['owner', 'member'])],
        ], [
            'user_id.required' => 'O usuário é obrigatório',
            'user_id.exists' => 'Usuário não encontrado',
            'company_id.required' => 'A empresa é obrigatória',
            'company_id.exists' => 'Empresa não encontrada',
            'role.required' => 'O papel é obrigatório',
            'role.in' => 'O papel deve ser proprietário ou membro'
        ]);

        // Verifica se já existe um vínculo ativo
        $exists = CompanyUser::where('company_id', $validated['company_id'])
            ->where('user_id', $validated['user_id'])
            ->where('status', true)
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Este usuário já está vinculado a esta empresa'
            ], 422);
        }

        // Verifica se existe um vínculo inativo para reativar
        $existingUser = CompanyUser::where('company_id', $validated['company_id'])
            ->where('user_id', $validated['user_id'])
            ->where('status', false)
            ->first();

        if ($existingUser) {
            $existingUser->update([
                'status' => true,
                'role' => $validated['role']
            ]);
        } else {
            CompanyUser::create([
                'company_id' => $validated['company_id'],
                'user_id' => $validated['user_id'],
                'role' => $validated['role'],
                'status' => true
            ]);
        }

        return response()->json([
            'message' => 'Usuário vinculado com sucesso'
        ]);
    }
}