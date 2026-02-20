<?php

namespace App\Http\Controllers\Admin\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanySocial;
use Inertia\Inertia;
use Illuminate\Http\Request;

class SocialController extends Controller
{
    /**
     * Display the social media page for a company.
     */
    public function show(Company $company)
    {
        $social = $company->socials()->firstOrCreate(['company_id' => $company->id]);

        return Inertia::render('Admin/Company/Socials/Index', [
            'company' => $company,
            'social' => $social,
        ]);
    }

    /**
     * Update the social media links for a company.
     */
    public function update(Request $request, Company $company)
    {
        $validated = $request->validate([
            'facebook' => 'nullable|url',
            'instagram' => 'nullable|url',
            'youtube' => 'nullable|url',
            'tiktok' => 'nullable|url',
            'telegram' => 'nullable|url',
            'linkedin' => 'nullable|url',
        ]);

        $social = $company->socials()->firstOrCreate(['company_id' => $company->id]);
        $social->update($validated);

        return redirect()->back()->with('success', 'Redes sociais atualizadas com sucesso!');
    }
}

