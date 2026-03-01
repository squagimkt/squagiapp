<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ColabUserPaymentSetting;
use App\Models\ColabPayment;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ColabUserPaymentSettingsController extends Controller
{
    /**
     * Display the payment settings and earnings table for a specific user
     */
    public function index($userId)
    {
        // Get the user
        $user = User::findOrFail($userId);

        // Get or create the user's payment settings
        $settings = ColabUserPaymentSetting::getOrCreate($userId);

        // Get all payments for this user (earnings table)
        $payments = ColabPayment::where('user_id', $userId)
            ->with(['service', 'expense', 'expenseColabPayment'])
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('admin/collaborators/payment-settings', [
            'user' => $user,
            'settings' => $settings,
            'payments' => $payments,
        ]);
    }

    /**
     * Update the payment settings for a specific user
     */
    public function update(Request $request, $userId)
    {
        $user = User::findOrFail($userId);

        // Validate the form
        $validated = $request->validate([
            'logo_development' => 'required|numeric|min:0',
            'logo_vectorization' => 'required|numeric|min:0',
            'art_feed' => 'required|numeric|min:0',
            'art_story' => 'required|numeric|min:0',
            'art_feed_story' => 'required|numeric|min:0',
            'art_custom' => 'required|numeric|min:0',
        ]);

        // Get or create and update settings
        $settings = ColabUserPaymentSetting::getOrCreate($userId);
        $settings->update($validated);

        return redirect()->back()->with('success', 'Configurações de pagamento atualizadas com sucesso!');
    }
}
