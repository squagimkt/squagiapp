<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExpenseColabSetting;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ExpenseColabSettingsController extends Controller
{
    /**
     * Display the collaborator payment settings page
     */
    public function index()
    {
        $settings = ExpenseColabSetting::getGlobal();

        return Inertia::render('admin/settings/CollaboratorsPayments', [
            'settings' => [
                'logo_development' => (float) $settings->logo_development,
                'logo_vectorization' => (float) $settings->logo_vectorization,
                'art_feed' => (float) $settings->art_feed,
                'art_story' => (float) $settings->art_story,
                'art_feed_story' => (float) $settings->art_feed_story,
                'art_custom' => (float) $settings->art_custom,
            ]
        ]);
    }

    /**
     * Update settings
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'logo_development' => 'required|numeric|min:0',
            'logo_vectorization' => 'required|numeric|min:0',
            'art_feed' => 'required|numeric|min:0',
            'art_story' => 'required|numeric|min:0',
            'art_feed_story' => 'required|numeric|min:0',
            'art_custom' => 'required|numeric|min:0',
        ]);

        $settings = ExpenseColabSetting::getGlobal();
        $settings->update($validated);

        return back()->with('success', 'Configurações de ganhos atualizadas com sucesso!');
    }
}
