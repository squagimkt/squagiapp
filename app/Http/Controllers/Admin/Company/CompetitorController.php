<?php

namespace App\Http\Controllers\Admin\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyCompetitor;
use Inertia\Inertia;
use Illuminate\Http\Request;

class CompetitorController extends Controller
{
    /**
     * Display the competitors page for a company.
     */
    public function show(Company $company)
    {
        $competitors = $company->competitors()->get();

        return Inertia::render('admin/company/competitors/Index', [
            'company' => $company,
            'competitors' => $competitors,
        ]);
    }

    /**
     * Store a new competitor for the company.
     */
    public function store(Request $request, Company $company)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'site' => 'nullable|string|url',
            'instagram' => 'nullable|string|url',
            'youtube' => 'nullable|string|url',
            'tiktok' => 'nullable|string|url',
        ]);

        $competitor = $company->competitors()->create($validated);

        return response()->json([
            'message' => 'Concorrente adicionado com sucesso!',
            'competitor' => $competitor,
        ], 201);
    }

    /**
     * Update a competitor for the company.
     */
    public function update(Request $request, Company $company, CompanyCompetitor $competitor)
    {
        // Verify the competitor belongs to the company
        if ($competitor->company_id !== $company->id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'site' => 'nullable|string|url',
            'instagram' => 'nullable|string|url',
            'youtube' => 'nullable|string|url',
            'tiktok' => 'nullable|string|url',
        ]);

        $competitor->update($validated);

        return response()->json([
            'message' => 'Concorrente atualizado com sucesso!',
            'competitor' => $competitor,
        ]);
    }

    /**
     * Delete a competitor for the company.
     */
    public function destroy(Company $company, CompanyCompetitor $competitor)
    {
        // Verify the competitor belongs to the company
        if ($competitor->company_id !== $company->id) {
            abort(403);
        }

        $competitorId = $competitor->id;
        $competitor->delete();

        return response()->json([
            'message' => 'Concorrente removido com sucesso!',
            'deleted_id' => $competitorId,
        ]);
    }
}
