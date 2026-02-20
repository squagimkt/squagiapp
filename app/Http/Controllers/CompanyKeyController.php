<?php

namespace App\Http\Controllers;

use App\Models\CompanyKey;
use App\Models\Company;
use App\Http\Requests\StoreCompanyKeyRequest;
use App\Http\Requests\UpdateCompanyKeyRequest;
use App\Http\Requests\VerifyPasswordForKeyRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CompanyKeyController extends Controller
{
    /**
     * Display a listing of company keys
     */
    public function index(Company $company)
    {
        $this->authorize('viewAny', $company);

        $keys = $company->keys()
            ->where('is_active', true)
            ->with(['creator', 'updater'])
            ->latest()
            ->paginate(10);

        return Inertia::render('admin/company/keys/index', [
            'company' => $company,
            'keys' => $keys,
        ]);
    }

    /**
     * Show the form for creating a new company key
     */
    public function create(Company $company)
    {
        $this->authorize('create', $company);

        return Inertia::render('admin/company/keys/create', [
            'company' => $company,
        ]);
    }

    /**
     * Store a newly created company key in storage
     */
    public function store(StoreCompanyKeyRequest $request, Company $company)
    {
        $this->authorize('create', $company);

        $validated = $request->validated();
        $validated['company_id'] = $company->id;
        $validated['created_by'] = auth()->id();

        // Check for idempotency - prevent duplicate submissions
        if (!empty($validated['idempotency_key'])) {
            $existing = CompanyKey::where('idempotency_key', $validated['idempotency_key'])
                ->where('company_id', $company->id)
                ->first();
            if ($existing) {
                return redirect()
                    ->route('admin.companies.keys.index', $company)
                    ->with('success', 'Chave de acesso criada com sucesso!');
            }
        }

        // Set lock timestamp
        $validated['idempotency_lock_at'] = now();

        // Generate automatic name based on type
        $typeLabel = [
            'simple' => 'Simples',
            'ftps' => 'FTPS',
            'ssh' => 'SSH',
            'smtp' => 'SMTP',
            'api' => 'API',
            'database' => 'Banco de Dados',
        ][$validated['type']] ?? $validated['type'];
        $validated['name'] = $typeLabel . ' - ' . now()->format('d/m/Y H:i');

        $key = CompanyKey::create($validated);

        return redirect()
            ->route('admin.companies.keys.index', $company)
            ->with('success', 'Chave de acesso criada com sucesso!');
    }

    /**
     * Show the form for editing the specified resource
     */
    public function edit(Company $company, CompanyKey $key)
    {
        $this->authorize('update', $key);

        $types = [
            'simple' => 'Simples (URL + Login + Senha)',
            'ftps' => 'FTPS',
            'ssh' => 'SSH',
            'smtp' => 'SMTP',
            'api' => 'API',
            'database' => 'Banco de Dados',
            'custom' => 'Customizado',
        ];

        // Preparar dados da chave com campos descriptografados
        // Campos criptografados SEMPRE vêm vazios para edição (segurança)
        $keyData = [
            'id' => $key->id,
            'company_id' => $key->company_id,
            'type' => $key->type,
            'description' => $key->description,
            'host' => $key->host,
            'port' => $key->port,
            'login' => $key->login,
            'password' => '', // Sempre vazio - deve ser alterado apenas se preenchido
            'credentials' => [], // Sempre vazio - deve ser alterado apenas se preenchido
            'is_active' => $key->is_active,
            'created_at' => $key->created_at,
            'updated_at' => $key->updated_at,
        ];

        // DEBUG LOG
        \Log::info('CompanyKeyController.edit() - Preparando resposta', [
            'company_id' => $company->id,
            'key_id' => $key->id,
            'keyData' => $keyData,
            'keyData_json' => json_encode($keyData),
        ]);

        return Inertia::render('admin/company/keys/edit', [
            'company' => $company,
            'credential' => $keyData,
            'types' => $types,
        ]);
    }

    /**
     * Update the specified resource in storage
     */
    public function update(UpdateCompanyKeyRequest $request, Company $company, CompanyKey $key)
    {
        $this->authorize('update', $key);

        $validated = $request->validated();
        $validated['updated_by'] = auth()->id();

        // Para campos criptografados que não foram alterados (vazios),
        // devemos preservar os valores antigos
        if (!isset($validated['password'])) {
            // Remove password do array para não sobrescrever com vazio
            unset($validated['password']);
        } elseif ($validated['password'] === '') {
            // Se está explicitamente vazio, remove para manter o anterior
            unset($validated['password']);
        }

        if (!isset($validated['credentials'])) {
            // Remove credentials do array para não sobrescrever com vazio
            unset($validated['credentials']);
        } elseif (empty($validated['credentials'])) {
            // Se está vazio, remove para manter o anterior
            unset($validated['credentials']);
        }

        $key->update($validated);

        return redirect()
            ->route('admin.companies.keys.index', $company)
            ->with('success', 'Chave de acesso atualizada com sucesso!');
    }

    /**
     * Remove the specified resource from storage
     */
    public function destroy(Company $company, CompanyKey $key)
    {
        $this->authorize('delete', $key);

        $key->delete();

        return redirect()
            ->route('admin.companies.keys.index', $company)
            ->with('success', 'Chave de acesso removida com sucesso!');
    }

    /**
     * Show a specific key (requires password verification)
     */
    public function show(Company $company, CompanyKey $key)
    {
        $this->authorize('view', $key);

        return Inertia::render('admin/company/keys/show', [
            'company' => $company,
            'key' => $key,
        ]);
    }

    /**
     * Verify user password and return decrypted key data
     */
    public function verifyAndReveal(VerifyPasswordForKeyRequest $request, Company $company, CompanyKey $key)
    {
        $this->authorize('view', $key);

        $validated = $request->validated();

        // Verify password
        if (!Hash::check($validated['password'], auth()->user()->password)) {
            throw ValidationException::withMessages([
                'password' => 'A senha fornecida está incorreta.',
            ]);
        }

        // Mark as used
        $key->markAsUsed();

        // Return decrypted data
        return response()->json([
            'host' => $key->host,
            'port' => $key->port,
            'login' => $key->login,
            'password' => $key->password,
            'credentials' => $key->credentials,
        ]);
    }

    /**
     * Toggle key active status
     */
    public function toggle(Company $company, CompanyKey $key)
    {
        $this->authorize('update', $key);

        $key->update([
            'is_active' => !$key->is_active,
            'updated_by' => auth()->id(),
        ]);

        return back()->with('success', 'Status da chave atualizado com sucesso!');
    }
}
