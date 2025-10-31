<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CollaboratorController extends Controller
{
    /**
     * Display a listing of collaborators (admin and colab roles only).
     */
    public function index(Request $request)
    {
        $query = User::whereIn('role', ['admin', 'colab'])
            ->orderBy('first_name');

        // Search filter
        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $perPage = $request->input('perPage', 10);
        $users = $query->paginate($perPage);

        return Inertia::render('admin/collaborators/index', [
            'usersData' => $users->items(),
            'usersMeta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
            'q' => $request->input('q', ''),
        ]);
    }

    /**
     * Display the specified collaborator.
     */
    public function show(int $id)
    {
        $user = User::whereIn('role', ['admin', 'colab'])
            ->findOrFail($id);

        return Inertia::render('admin/collaborators/view', [
            'user' => $user,
        ]);
    }

    /**
     * Update the specified collaborator.
     */
    public function update(Request $request, int $id)
    {
        $user = User::whereIn('role', ['admin', 'colab'])
            ->findOrFail($id);

        $rules = [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'required|string|min:10|max:11|unique:users,phone,' . $user->id,
            'pix_type' => 'nullable|in:cpf,cnpj,email,phone,random',
            'pix' => 'nullable|string|max:255',
        ];

        if ($request->filled('password')) {
            $rules['password'] = 'min:6';
        }

        $validated = $request->validate($rules);

        if (!$request->filled('password')) {
            unset($validated['password']);
        } else {
            $validated['password'] = bcrypt($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('admin.collaborators.show', $user->id)
            ->with('success', 'Colaborador atualizado com sucesso!');
    }

    /**
     * Toggle the status of a collaborator (active/inactive).
     */
    public function toggle(Request $request, int $id)
    {
        $user = User::whereIn('role', ['admin', 'colab'])
            ->findOrFail($id);

        $newStatus = $request->input('status') == 1 ? true : false;
        $user->update(['status' => $newStatus]);

        return response()->json([
            'success' => true,
            'status' => $newStatus ? 1 : 0,
            'message' => 'Status atualizado com sucesso!'
        ]);
    }
}
