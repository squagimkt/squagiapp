<?php

namespace App\Http\Controllers;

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
            'role' => ['required', Rule::in(array_merge(['owner'], User::COLLABORATOR_ROLES))],
        ], [
            'user_id.required' => 'O usuário é obrigatório',
            'user_id.unique' => 'Este usuário já está vinculado à empresa',
            'role.required' => 'O papel é obrigatório',
            'role.in' => 'O papel deve ser proprietário ou colaborador'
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
            'role' => ['required', Rule::in(array_merge(['owner'], User::COLLABORATOR_ROLES))],
        ], [
            'role.required' => 'O papel é obrigatório',
            'role.in' => 'O papel deve ser proprietário ou colaborador'
        ]);

        $user->update($validated);

        return redirect()->route('admin.companies.users.index', $company)
            ->with('success', 'Usuário atualizado com sucesso');
    }

    public function destroy(Company $company, CompanyUser $user)
    {
        // Não remove o registro, apenas marca como inativo
        $user->update(['status' => false]);

        return redirect()->route('admin.companies.users.index', $company)
            ->with('success', 'Usuário desvinculado com sucesso');
    }
}