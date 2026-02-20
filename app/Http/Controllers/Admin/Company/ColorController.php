<?php

namespace App\Http\Controllers\Admin\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyColor;
use Inertia\Inertia;
use Illuminate\Http\Request;

class ColorController extends Controller
{
    /**
     * Display the colors page for a company.
     */
    public function show(Company $company)
    {
        $colors = $company->colors()->get();

        return Inertia::render('admin/company/colors/Index', [
            'company' => $company,
            'colors' => $colors,
        ]);
    }

    /**
     * Store a new color for the company.
     */
    public function store(Request $request, Company $company)
    {
        $validated = $request->validate([
            'color_code' => 'required|string|regex:/^#[0-9A-F]{6}$/i',
        ]);

        $color = $company->colors()->create($validated);

        return response()->json([
            'message' => 'Cor adicionada com sucesso!',
            'color' => $color,
        ], 201);
    }

    /**
     * Update a color for the company.
     */
    public function update(Request $request, Company $company, CompanyColor $color)
    {
        // Verify the color belongs to the company
        if ($color->company_id !== $company->id) {
            abort(403);
        }

        $validated = $request->validate([
            'color_code' => 'required|string|regex:/^#[0-9A-F]{6}$/i',
        ]);

        $color->update($validated);

        return response()->json([
            'message' => 'Cor atualizada com sucesso!',
            'color' => $color,
        ]);
    }

    /**
     * Delete a color for the company.
     */
    public function destroy(Company $company, CompanyColor $color)
    {
        // Verify the color belongs to the company
        if ($color->company_id !== $company->id) {
            abort(403);
        }

        $colorId = $color->id;
        $color->delete();

        return response()->json([
            'message' => 'Cor removida com sucesso!',
            'deleted_id' => $colorId,
        ]);
    }
}
