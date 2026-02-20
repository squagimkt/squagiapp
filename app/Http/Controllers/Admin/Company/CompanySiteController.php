<?php

namespace App\Http\Controllers\Admin\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanySite;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CompanySiteController extends Controller
{
    public function index(Company $company)
    {
        $site = $company->site;

        return Inertia::render('admin/company/site/Index', [
            'company' => $company,
            'site' => $site,
        ]);
    }

    public function store(Request $request, Company $company)
    {
        $validated = $request->validate([
            'hospedagem' => 'nullable|string',
            'hospedagem_status' => 'boolean',
            'dominio' => 'nullable|url',
            'dominio_status' => 'nullable|in:Registrado,Disponível,Congelado',
            'desenvolvido_pela_squagi' => 'boolean',
        ]);

        // Se hospedagem_status for false, limpa o campo hospedagem
        if (!$validated['hospedagem_status']) {
            $validated['hospedagem'] = null;
        }

        $site = $company->site ?? new CompanySite();
        $site->company_id = $company->id;
        $site->fill($validated)->save();

        return response()->json(['site' => $site], 200);
    }

    public function update(Request $request, Company $company, CompanySite $site)
    {
        $validated = $request->validate([
            'hospedagem' => 'nullable|string',
            'hospedagem_status' => 'boolean',
            'dominio' => 'nullable|url',
            'dominio_status' => 'nullable|in:Registrado,Disponível,Congelado',
            'desenvolvido_pela_squagi' => 'boolean',
        ]);

        // Se hospedagem_status for false, limpa o campo hospedagem
        if (!$validated['hospedagem_status']) {
            $validated['hospedagem'] = null;
        }

        $site->fill($validated)->save();

        return response()->json(['site' => $site], 200);
    }
}
