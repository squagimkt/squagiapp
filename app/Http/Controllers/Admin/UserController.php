<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = trim($request->input('q', ''));
        $page = max(1, (int) $request->input('page', 1));
        $perPage = (int) $request->input('perPage', 25);

        $query = User::where('role', 'user')->select(['id', 'first_name', 'last_name', 'email', 'phone', 'status', 'created_at']);

        if ($q) {
            $query->where(function ($q2) use ($q) {
                if (is_numeric($q)) {
                    $q2->where('id', $q);
                } else {
                    $q2->where('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%");
                }
            });
        }

        $query->with(['companies' => function ($q) {
            $q->select('companies.id', 'companies.name')
                ->where('company_users.status', true)
                ->orderBy('companies.name');
        }]);

        $query->orderBy('created_at', 'desc');

        // Se perPage é 0, retorna todos os registros sem paginação
        if ($perPage <= 0) {
            $users = $query->get();
            $usersData = [
                'data' => $users->toArray(),
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $users->count(),
                    'total' => $users->count(),
                    'from' => 1,
                    'to' => $users->count(),
                ],
            ];
        } else {
            $users = $query->paginate($perPage, ['*'], 'page', $page);
            $usersData = [
                'data' => $users->items(),
                'meta' => [
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                    'from' => $users->firstItem() ?? 0,
                    'to' => $users->lastItem() ?? 0,
                ],
            ];
        }

        return Inertia::render('admin/users/index', [
            'users' => $usersData,
            'q' => $q,
            'perPage' => $perPage,
        ]);
    }


    public function create()
    {
        return Inertia::render('admin/users/create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:50',
            'password' => 'required|string|min:6',
            'notify_push' => 'nullable|boolean',
            'notify_sms' => 'nullable|boolean',
            'notify_whatsapp' => 'nullable|boolean',
            'notify_email' => 'nullable|boolean',
            'idempotency_key' => 'nullable|string|max:255',
        ]);

        // Check for idempotent duplicate
        if (!empty($data['idempotency_key'])) {
            $existingUser = User::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existingUser) {
                // Return the existing user instead of creating a duplicate
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Usuário criado com sucesso',
                        'user' => [
                            'id' => $existingUser->id,
                            'first_name' => $existingUser->first_name,
                            'last_name' => $existingUser->last_name,
                            'email' => $existingUser->email,
                            'phone' => $existingUser->phone,
                        ],
                    ], 201);
                }
                return redirect()->route('admin.users.view', ['user' => $existingUser->id]);
            }
        }

        // Validação: garantir que pelo menos uma notificação está ativada
        $hasNotification = ($data['notify_push'] ?? false) 
            || ($data['notify_sms'] ?? false) 
            || ($data['notify_whatsapp'] ?? false) 
            || ($data['notify_email'] ?? false);

        if (!$hasNotification) {
            return back()->withErrors(['notify' => 'Você deve selecionar pelo menos uma forma de notificação.'])->withInput();
        }

        // Verifica duplicatas antes de criar o usuário
        $emailUser = null;
        $phoneUser = null;

        if (!empty($data['email'])) {
            $emailUser = User::where('email', $data['email'])->first();
        }

        if (!empty($data['phone'])) {
            $phoneUser = User::where('phone', $data['phone'])->first();
        }

        // Se encontrou duplicatas, retorna mensagem personalizada
        if ($emailUser || $phoneUser) {
            // Se a requisição espera JSON (Ajax/fetch), retorne estrutura simples com links
            if ($request->expectsJson()) {
                $emailLink = $emailUser ? url("/admin/users/{$emailUser->id}/view") : null;
                $phoneLink = $phoneUser ? url("/admin/users/{$phoneUser->id}/view") : null;

                // Mesmo usuário usando ambos
                if ($emailUser && $phoneUser && $emailUser->id === $phoneUser->id) {
                    return response()->json([
                        'errors' => [
                            'duplicate' => [
                                'both' => $emailLink,
                            ],
                        ],
                    ], 422);
                }

                return response()->json([
                    'errors' => [
                        'duplicate' => [
                            'email' => $emailLink,
                            'phone' => $phoneLink,
                        ],
                    ],
                ], 422);
            }

            // Comportamento para formulários normais (non-AJAX) — mantém links HTML
            $messages = [];

            if ($emailUser && $phoneUser && $emailUser->id === $phoneUser->id) {
                $url = url("/admin/users/{$emailUser->id}/view");
                $link = "<a href=\"{$url}\" target=\"_blank\" class=\"text-blue-500 underline\">E-mail e WhatsApp existente</a>";
                return back()->withErrors(['duplicate' => $link])->withInput();
            }

            if ($emailUser) {
                $url = url("/admin/users/{$emailUser->id}/view");
                $messages[] = "<a href=\"{$url}\" target=\"_blank\" class=\"text-blue-500 underline\">E-mail existente</a>";
            }

            if ($phoneUser) {
                $url = url("/admin/users/{$phoneUser->id}/view");
                $messages[] = "<a href=\"{$url}\" target=\"_blank\" class=\"text-blue-500 underline\">WhatsApp existente</a>";
            }

            return back()->withErrors(['duplicate' => implode(' e ', $messages)])->withInput();
        }

        // Nenhum duplicado, pode criar normalmente
        $user = User::create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => 'user',
            'status' => 1,
            'notify_push' => $data['notify_push'] ?? false,
            'notify_sms' => $data['notify_sms'] ?? false,
            'notify_whatsapp' => $data['notify_whatsapp'] ?? true,
            'notify_email' => $data['notify_email'] ?? false,
            'idempotency_key' => $data['idempotency_key'] ?? null,
            'idempotency_lock_at' => !empty($data['idempotency_key']) ? now() : null,
        ]);

        // Se for requisição JSON, retorna os dados do usuário
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Usuário criado com sucesso',
                'user' => [
                    'id' => $user->id,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                ],
            ], 201);
        }

        return redirect()->route('admin.users.index');
    }

    public function edit(User $user)
    {
        return Inertia::render('admin/users/view', [
            'user' => $user,
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'email' => "required|email|unique:users,email,{$user->id}",
            'phone' => "nullable|string|max:50|unique:users,phone,{$user->id}",
            'password' => 'nullable|string|min:6|confirmed',
            'notify_push' => 'nullable|boolean',
            'notify_sms' => 'nullable|boolean',
            'notify_whatsapp' => 'nullable|boolean',
            'notify_email' => 'nullable|boolean',
        ]);

        // Validação: garantir que pelo menos uma notificação está ativada
        $hasNotification = ($data['notify_push'] ?? $user->notify_push) 
            || ($data['notify_sms'] ?? $user->notify_sms) 
            || ($data['notify_whatsapp'] ?? $user->notify_whatsapp) 
            || ($data['notify_email'] ?? $user->notify_email);

        if (!$hasNotification) {
            if ($request->expectsJson()) {
                return response()->json(['errors' => ['notify' => ['Você deve selecionar pelo menos uma forma de notificação.']]], 422);
            }
            return back()->withErrors(['notify' => 'Você deve selecionar pelo menos uma forma de notificação.'])->withInput();
        }

        $user->first_name = $data['first_name'];
        $user->last_name = $data['last_name'] ?? null;
        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;
        $user->notify_push = $data['notify_push'] ?? false;
        $user->notify_sms = $data['notify_sms'] ?? false;
        $user->notify_whatsapp = $data['notify_whatsapp'] ?? false;
        $user->notify_email = $data['notify_email'] ?? false;

        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Usuário atualizado com sucesso!']);
        }

        return back()->with('success', 'Usuário atualizado com sucesso!');
    }

    public function toggle(Request $request, User $user)
    {
        $requested = $request->input('status');
        if ($requested !== null) {
            $user->status = (int) $requested;
        } else {
            $user->status = $user->status ? 0 : 1;
        }

        $user->save();

        return response()->json(['success' => true, 'status' => $user->status]);
    }

    public function search(Request $request)
    {
        $email = $request->input('email');
        $phone = $request->input('phone');
        $excludeId = $request->input('excludeId');

        $emailUser = null;
        $phoneUser = null;

        if ($email) {
            $emailUser = User::where('email', $email)
                ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
                ->first();
        }

        if ($phone) {
            $phoneUser = User::where('phone', $phone)
                ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
                ->first();
        }

        // Se encontrou o mesmo usuário com email e telefone duplicados
        if ($emailUser && $phoneUser && $emailUser->id === $phoneUser->id) {
            return response()->json([
                'singleUser' => [
                    'id' => $emailUser->id,
                    'name' => $emailUser->first_name . ' ' . $emailUser->last_name,
                    'email' => $emailUser->email,
                    'phone' => $this->formatPhone($emailUser->phone),
                    'created_at' => $emailUser->created_at->format('d/m/Y')
                ]
            ]);
        }

        // Retorna usuários separados se encontrou duplicatas diferentes
        return response()->json([
            'emailUser' => $emailUser ? [
                'id' => $emailUser->id,
                'name' => $emailUser->first_name . ' ' . $emailUser->last_name,
                'email' => $emailUser->email,
                'phone' => $this->formatPhone($emailUser->phone),
                'created_at' => $emailUser->created_at->format('d/m/Y')
            ] : null,
            'phoneUser' => $phoneUser ? [
                'id' => $phoneUser->id,
                'name' => $phoneUser->first_name . ' ' . $phoneUser->last_name,
                'email' => $phoneUser->email,
                'phone' => $this->formatPhone($phoneUser->phone),
                'created_at' => $phoneUser->created_at->format('d/m/Y')
            ] : null
        ]);
    }

    private function formatPhone($phone)
    {
        if (!$phone) return '';
        $phone = preg_replace('/\D/', '', $phone);
        if (strlen($phone) === 11) {
            return '(' . substr($phone, 0, 2) . ') ' . substr($phone, 2, 5) . '-' . substr($phone, 7);
        }
        if (strlen($phone) === 10) {
            return '(' . substr($phone, 0, 2) . ') ' . substr($phone, 2, 4) . '-' . substr($phone, 6);
        }
        return $phone;
    }
}
