<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Expense;
use App\Enums\StatusEnum;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CollaboratorController extends Controller
{
    /**
     * Display a listing of collaborators (admin and collaborator roles).
     */
    public function index(Request $request)
    {
        $query = User::whereIn('role', ['admin', ...User::COLLABORATOR_ROLES])
            ->orderBy('first_name');

        // Search filter
        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Handle perPage: 0 or negative means return all without pagination
        $perPage = (int) $request->input('perPage', 25);
        
        if ($perPage <= 0) {
            // Return all results without pagination
            $users = $query->get();
            $total = $users->count();
            
            return Inertia::render('admin/collaborators/index', [
                'usersData' => $users,
                'usersMeta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 0,
                    'total' => $total,
                    'from' => $total > 0 ? 1 : 0,
                    'to' => $total,
                ],
                'q' => $request->input('q', ''),
                'filters' => [
                    'q' => $request->input('q', ''),
                    'perPage' => 0,
                ],
            ]);
        }

        // Normal pagination
        $users = $query->paginate($perPage);

        return Inertia::render('admin/collaborators/index', [
            'usersData' => $users->items(),
            'usersMeta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'from' => $users->firstItem(),
                'to' => $users->lastItem(),
            ],
            'q' => $request->input('q', ''),
            'filters' => [
                'q' => $request->input('q', ''),
                'perPage' => $perPage,
            ],
        ]);
    }

    /**
     * Return a JSON list of collaborators (admin and collaborator roles) for AJAX consumers.
     */
    public function listJson(Request $request)
    {
        $query = User::whereIn('role', ['admin', ...User::COLLABORATOR_ROLES])
            ->orderBy('first_name');

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $perPage = (int) $request->input('perPage', 1000);
        $users = $query->paginate(max(1, $perPage));

        $items = collect($users->items())->map(function ($u) {
            return [
                'id' => $u->id,
                'first_name' => $u->first_name,
                'last_name' => $u->last_name,
                'email' => $u->email,
                'role' => $u->role,
            ];
        })->values();

        return response()->json(['data' => $items, 'meta' => [
            'current_page' => $users->currentPage(),
            'last_page' => $users->lastPage(),
            'per_page' => $users->perPage(),
            'total' => $users->total(),
        ]]);
    }

    /**
     * Display the specified collaborator.
     */
    public function show(int $id)
    {
        $user = User::whereIn('role', ['admin', ...User::COLLABORATOR_ROLES])
            ->findOrFail($id);

        return Inertia::render('admin/collaborators/view', [
            'user' => $user,
        ]);
    }

    /**
     * Show the create collaborator form (admin can create collaborator or admin).
     */
    public function create()
    {
        return Inertia::render('admin/collaborators/create');
    }

    /**
     * Update the specified collaborator.
     */
    public function update(Request $request, int $id)
    {
        $user = User::whereIn('role', ['admin', ...User::COLLABORATOR_ROLES])
            ->findOrFail($id);

        $rules = [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'required|string|min:10|max:11|unique:users,phone,' . $user->id,
            'pix_type' => 'nullable|in:cpf,cnpj,email,phone,random',
            'pix' => 'nullable|string|max:255',
            'notify_push' => 'nullable|boolean',
            'notify_sms' => 'nullable|boolean',
            'notify_whatsapp' => 'nullable|boolean',
            'notify_email' => 'nullable|boolean',
        ];

        if ($request->filled('password')) {
            $rules['password'] = 'min:6';
        }

        $validated = $request->validate($rules);

        // Validação: garantir que pelo menos uma notificação está ativada
        $hasNotification = ($validated['notify_push'] ?? $user->notify_push) 
            || ($validated['notify_sms'] ?? $user->notify_sms) 
            || ($validated['notify_whatsapp'] ?? $user->notify_whatsapp) 
            || ($validated['notify_email'] ?? $user->notify_email);

        if (!$hasNotification) {
            if ($request->expectsJson()) {
                return response()->json(['errors' => ['notify' => ['Você deve selecionar pelo menos uma forma de notificação.']]], 422);
            }
            return back()->withErrors(['notify' => 'Você deve selecionar pelo menos uma forma de notificação.'])->withInput();
        }

        if (!$request->filled('password')) {
            unset($validated['password']);
        } else {
            $validated['password'] = bcrypt($validated['password']);
        }

        $validated['notify_push'] = $validated['notify_push'] ?? false;
        $validated['notify_sms'] = $validated['notify_sms'] ?? false;
        $validated['notify_whatsapp'] = $validated['notify_whatsapp'] ?? false;
        $validated['notify_email'] = $validated['notify_email'] ?? false;

        $user->update($validated);

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('admin.collaborators.show', $user->id)
            ->with('success', 'Colaborador atualizado com sucesso!');
    }

    /**
     * Store a newly created collaborator.
     */
    public function store(Request $request)
    {
        $rules = [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|min:10|max:11|unique:users,phone',
            'role' => 'required|in:designer,traffic_manager,developer,developer_wp,manager,financial,accounting,lawyer,seller,admin',
            'password' => 'nullable|min:6',
            'notify_push' => 'nullable|boolean',
            'notify_sms' => 'nullable|boolean',
            'notify_whatsapp' => 'nullable|boolean',
            'notify_email' => 'nullable|boolean',
        ];

        $validated = $request->validate($rules);

        // Validação: garantir que pelo menos uma notificação está ativada
        $hasNotification = ($validated['notify_push'] ?? false) 
            || ($validated['notify_sms'] ?? false) 
            || ($validated['notify_whatsapp'] ?? false) 
            || ($validated['notify_email'] ?? false);

        if (!$hasNotification) {
            return back()->withErrors(['notify' => 'Você deve selecionar pelo menos uma forma de notificação.'])->withInput();
        }

        if (empty($validated['password'])) {
            // Generate a random password if not provided (6 chars)
            $password = bin2hex(random_bytes(3));
            $validated['password'] = $password;
            $generatedPassword = $password;
        } else {
            $generatedPassword = null;
        }

        $validated['password'] = bcrypt($validated['password']);
        $validated['status'] = 1;
        $validated['notify_push'] = $validated['notify_push'] ?? false;
        $validated['notify_sms'] = $validated['notify_sms'] ?? false;
        $validated['notify_whatsapp'] = $validated['notify_whatsapp'] ?? true;
        $validated['notify_email'] = $validated['notify_email'] ?? false;

        $user = User::create($validated);

        // After creating, redirect to the collaborator view
        if ($generatedPassword) {
            // If we generated a password, flash it so admin can copy it
            return redirect()->route('admin.collaborators.show', $user->id)
                ->with('success', 'Colaborador criado com sucesso!')
                ->with('generated_password', $generatedPassword);
        }

        return redirect()->route('admin.collaborators.show', $user->id)
            ->with('success', 'Colaborador criado com sucesso!');
    }

    /**
     * Toggle the status of a collaborator (active/inactive).
     */
    public function toggle(Request $request, int $id)
    {
        $user = User::whereIn('role', ['admin', ...User::COLLABORATOR_ROLES])
            ->findOrFail($id);

        $newStatus = $request->input('status') == 1 ? true : false;
        $user->update(['status' => $newStatus]);

        return response()->json([
            'success' => true,
            'status' => $newStatus ? 1 : 0,
            'message' => 'Status atualizado com sucesso!'
        ]);
    }

    /**
     * View collaborator expenses (similar layout to company expenses page)
     */
    public function expenses(Request $request, User $user)
    {
        // Basic filters
        $q = trim($request->input('q', ''));
        $status = $request->input('status', '');
        $type = $request->input('type', '');
        $dateStart = $request->input('dateStart', '');
        $dateEnd = $request->input('dateEnd', '');
        $page = max(1, (int) $request->input('page', 1));
        $perPage = max(1, (int) $request->input('perPage', 10));

        // Base query: expenses belonging to this collaborator (user)
        $query = Expense::query()
            ->where('user_id', $user->id)
            ->with(['category', 'user', 'company', 'payments']);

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

        // Clone for stats after filters
        $statsQuery = clone $query;

        $query->orderBy('payment_limit_date', 'desc');
        $expenses = $query->paginate($perPage, ['*'], 'page', $page);

        // Statistics
        $all = $statsQuery->get();
        $statistics = [
            'total' => $all->count(),
            'pending' => $all->where('status', StatusEnum::EXPENSE_PENDING)->count(),
            'paid' => $all->where('status', StatusEnum::EXPENSE_PAID)->count(),
            'overdue' => $all->where('status', StatusEnum::EXPENSE_PENDING)->where('payment_limit_date', '<', now())->count(),
            'total_value' => $all->sum('value'),
            'pending_value' => $all->where('status', StatusEnum::EXPENSE_PENDING)->sum('value'),
            'paid_value' => $all->where('status', StatusEnum::EXPENSE_PAID)->sum('value'),
        ];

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
                    'is_overdue' => $expense->status === StatusEnum::EXPENSE_PENDING && $expense->payment_limit_date < now(),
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

        return Inertia::render('admin/collaborators/expenses', [
            'user' => $user,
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
}
