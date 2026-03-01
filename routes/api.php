<?php

use App\Http\Controllers\Admin\InvoiceAsaasController;
use App\Http\Controllers\Admin\SafeInvoiceController;
use App\Http\Controllers\Admin\ServiceArtFileController;
use App\Http\Controllers\Api\IntegrationController;
use App\Http\Controllers\Public\EstimateController;
use Illuminate\Support\Facades\Route;

// Rota do Webhook Asaas. URL final: /api/webhooks/asaas
Route::post('/webhooks/asaas', [InvoiceAsaasController::class, 'webhook'])
    ->middleware('throttle.webhook')
    ->name('api.webhooks.asaas');

// Check if company exists by data
Route::post('/companies/check-exists', [EstimateController::class, 'checkCompanyExists'])->name('api.companies.check-exists');

// Check if lead data already exists (email/phone in users or companies)
Route::post('/leads/check-exists', [EstimateController::class, 'checkLeadExists'])->name('api.leads.check-exists');

// Timeline do Lead
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/leads/{lead}/timeline', function (\App\Models\Lead $lead) {
        // Buscar todos os eventos de histórico
        $timeline = collect();

        // 1. Notas do lead
        $notes = $lead->notes()->get();
        $timeline = $timeline->merge(
            $notes->map(fn($note) => [
                'type' => 'note',
                'date' => $note->created_at,
                'title' => 'Nota Adicionada',
                'description' => $note->description,
                'user_name' => $note->user?->name ?? 'Desconhecido',
                'id' => 'note-' . $note->id,
            ])
        );

        // 2. Lembretes do lead
        $reminders = $lead->reminders()->get();
        $timeline = $timeline->merge(
            $reminders->map(fn($reminder) => [
                'type' => 'reminder',
                'date' => $reminder->created_at,
                'title' => $reminder->sent ? 'Lembrete Enviado' : 'Lembrete Criado',
                'description' => $reminder->description,
                'reminder_date' => $reminder->reminder_datetime,
                'status' => $reminder->sent ? 'sent' : 'pending',
                'id' => 'reminder-' . $reminder->id,
            ])
        );

        // 3. Orçamentos do lead
        $estimates = $lead->estimates()->get();
        $timeline = $timeline->merge(
            $estimates->map(fn($estimate) => [
                'type' => 'estimate',
                'date' => $estimate->created_at,
                'title' => 'Orçamento Criado',
                'number' => $estimate->id,
                'value' => $estimate->total ?? 0,
                'status' => $estimate->status ?? 'draft',
                'id' => 'estimate-' . $estimate->id,
            ])
        );

        // 4. Atividades de log do lead
        try {
            $activityLogs = \App\Models\ActivityLog::where('model_type', 'App\\Models\\Lead')
                ->where('model_id', $lead->id)
                ->orderBy('created_at', 'desc')
                ->get();

            $timeline = $timeline->merge(
                $activityLogs->map(fn($log) => [
                    'type' => 'activity',
                    'date' => $log->created_at,
                    'title' => match($log->action ?? 'created') {
                        'created' => 'Lead Criado',
                        'updated' => 'Dados Atualizados',
                        'deleted' => 'Lead Deletado',
                        'moved' => 'Estágio Alterado',
                        default => ucfirst($log->action ?? 'created'),
                    },
                    'description' => $log->description ?? '',
                    'user_name' => $log->user_name ?? 'Sistema',
                    'id' => 'activity-' . $log->id,
                ])
            );
        } catch (\Exception $e) {
            // If ActivityLog table doesn't exist, just skip
        }

        // Ordenar por data (mais recente primeiro)
        $timeline = $timeline->sortByDesc('date')->values();

        return response()->json([
            'timeline' => $timeline,
        ]);
    })->name('api.leads.timeline');
});

// ========== ROTAS DE INTEGRAÇÃO ==========
// ========== TEST ENDPOINTS (remove after testing) ==========
Route::get('/test/health', function () {
    return response()->json(['status' => 'ok', 'timestamp' => now()]);
});

Route::get('/test/auth-check', function (\Illuminate\Http\Request $request) {
    return response()->json([
        'authenticated' => $request->user() !== null,
        'user_id' => $request->user()?->id,
        'user_email' => $request->user()?->email,
        'guard' => auth()->getDefaultDriver(),
    ]);
})->middleware(['web', 'auth']);

// ========== SERVICE ART FILES ROUTES ==========
Route::prefix('service-art-files')->middleware(['web', 'auth', 'admin'])->group(function () {
    Route::post('/{serviceArt}', [ServiceArtFileController::class, 'store'])
        ->name('api.service-art-files.store');
    
    Route::get('/{serviceArt}', [ServiceArtFileController::class, 'getFilesByServiceArt'])
        ->name('api.service-art-files.list');
    
    Route::delete('/{serviceArtFile}', [ServiceArtFileController::class, 'destroy'])
        ->name('api.service-art-files.delete');
    
    Route::get('/{serviceArtFile}/download', [ServiceArtFileController::class, 'download'])
        ->name('api.service-art-files.download');
    
    Route::patch('/{serviceArtFile}/privacy', [ServiceArtFileController::class, 'updatePrivacy'])
        ->name('api.service-art-files.update-privacy');
});

// ========== INTEGRATION ROUTES ==========
Route::prefix('integration')->middleware(['web', 'auth', 'admin', 'throttle:60,1'])->group(function () {
    Route::get('/tokens', [IntegrationController::class, 'getTokens'])
        ->name('api.integration.tokens.list');

    Route::post('/tokens', [IntegrationController::class, 'createToken'])
        ->name('api.integration.tokens.create');

    Route::delete('/tokens/{token}', [IntegrationController::class, 'deleteToken'])
        ->name('api.integration.tokens.delete');

    Route::patch('/tokens/{token}/usage', [IntegrationController::class, 'updateTokenUsage'])
        ->name('api.integration.tokens.usage');
});

// ========== INTEGRATION API ROUTES (Token-based authentication) ==========
Route::prefix('integration')->middleware(['authenticate.api.token', 'throttle:30,1'])->group(function () {
    Route::post('/leads', [IntegrationController::class, 'createLead'])
        ->name('api.integration.leads.create');
});

// ========== ROTAS DE CRIAÇÃO SEGURA DE INVOICES ==========
Route::prefix('invoices')->middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    // Criação síncrona (processamento imediato)
    Route::post('/sync', [SafeInvoiceController::class, 'storeSync'])
        ->name('api.invoice.store-sync');

    // Criação assíncrona (enfileirada)
    Route::post('/async', [SafeInvoiceController::class, 'storeAsync'])
        ->name('api.invoice.store-async');

    // Verificar status de criação (para polling)
    Route::get('/status/{idempotencyKey}', [SafeInvoiceController::class, 'checkStatus'])
        ->name('api.invoice.status');

    // Retentar criação com novo idempotency_key
    Route::post('/retry', [SafeInvoiceController::class, 'retryCreate'])
        ->name('api.invoice.retry');
});

// ========== ROTA DE DIAGNÓSTICO ==========
Route::get('/test', function () {
    return response()->json([
        'message' => 'API routes are loaded',
        'timestamp' => now(),
    ]);
})->name('api.test');

Route::get('/debug/routes', function () {
    return response()->json([
        'message' => 'Routes are loaded',
        'timestamp' => now(),
    ]);
})->name('api.debug.routes');
