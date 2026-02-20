<?php

namespace App\Http\Controllers\Admin\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyFont;
use Inertia\Inertia;
use Illuminate\Http\Request;

class FontController extends Controller
{
    /**
     * Display the fonts page for a company.
     */
    public function show(Company $company)
    {
        $fonts = $company->fonts()->get();

        return Inertia::render('admin/company/fonts/Index', [
            'company' => $company,
            'fonts' => $fonts,
        ]);
    }

    /**
     * Store a new font for the company.
     */
    public function store(Request $request, Company $company)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'font_link' => 'nullable|string|url',
        ]);

        $font = $company->fonts()->create($validated);

        return response()->json([
            'message' => 'Fonte adicionada com sucesso!',
            'font' => $font,
        ], 201);
    }

    /**
     * Update a font for the company.
     */
    public function update(Request $request, Company $company, CompanyFont $font)
    {
        // Verify the font belongs to the company
        if ($font->company_id !== $company->id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'font_link' => 'nullable|string|url',
        ]);

        $font->update($validated);

        return response()->json([
            'message' => 'Fonte atualizada com sucesso!',
            'font' => $font,
        ]);
    }

    /**
     * Delete a font for the company.
     */
    public function destroy(Company $company, CompanyFont $font)
    {
        // Verify the font belongs to the company
        if ($font->company_id !== $company->id) {
            abort(403);
        }

        $fontId = $font->id;
        $font->delete();

        return response()->json([
            'message' => 'Fonte removida com sucesso!',
            'deleted_id' => $fontId,
        ]);
    }
}
