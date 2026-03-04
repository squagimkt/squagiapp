<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SecurityDashboardController;
use App\Http\Controllers\CronController;
use App\Models\Company;

// Public cron execution endpoint - respects scheduler rules
Route::get('/cron/index', function () {
    try {
        \Illuminate\Support\Facades\Log::info('⏱️ Iniciando execução do cron em ' . now()->format('Y-m-d H:i:s'));
        
        $output = [];
        
        // 1. Gerar Despesas - Executar apenas às 02:00
        if (now()->format('H:i') === '02:00') {
            try {
                \Illuminate\Support\Facades\Artisan::call('expenses:generate-recurring');
                $output['expenses:generate-recurring'] = 'OK (executado às 02:00)';
                \Illuminate\Support\Facades\Log::info('✅ Despesas recorrentes geradas');
            } catch (\Exception $e) {
                $output['expenses:generate-recurring'] = 'ERROR: ' . $e->getMessage();
                \Illuminate\Support\Facades\Log::error('❌ Erro ao gerar despesas: ' . $e->getMessage());
            }
        } else {
            $output['expenses:generate-recurring'] = 'PULADO (próxima execução às 02:00)';
        }
        
        // 2. Gerar Faturas - A cada 5 minutos
        try {
            \Illuminate\Support\Facades\Artisan::call('invoices:generate-recurring');
            $output['invoices:generate-recurring'] = 'OK';
            \Illuminate\Support\Facades\Log::info('✅ Faturas recorrentes geradas');
        } catch (\Exception $e) {
            $output['invoices:generate-recurring'] = 'ERROR: ' . $e->getMessage();
            \Illuminate\Support\Facades\Log::error('❌ Erro ao gerar faturas: ' . $e->getMessage());
        }
        
        // 3. Cancelar Links - A cada 5 minutos
        try {
            \Illuminate\Support\Facades\Artisan::call('asaas:cancel-expired-links');
            $output['asaas:cancel-expired-links'] = 'OK';
            \Illuminate\Support\Facades\Log::info('✅ Links Asaas expirados cancelados');
        } catch (\Exception $e) {
            $output['asaas:cancel-expired-links'] = 'ERROR: ' . $e->getMessage();
            \Illuminate\Support\Facades\Log::error('❌ Erro ao cancelar links: ' . $e->getMessage());
        }
        
        // 4. Atualizar Orçamentos - A cada 5 minutos
        try {
            \Illuminate\Support\Facades\Artisan::call('update-expired-estimates');
            $output['update-expired-estimates'] = 'OK';
            \Illuminate\Support\Facades\Log::info('✅ Orçamentos vencidos atualizados');
        } catch (\Exception $e) {
            $output['update-expired-estimates'] = 'ERROR: ' . $e->getMessage();
            \Illuminate\Support\Facades\Log::error('❌ Erro ao atualizar orçamentos: ' . $e->getMessage());
        }
        
        // 5. Enviar Lembretes - A cada minuto
        try {
            \Illuminate\Support\Facades\Artisan::call('reminders:send');
            $output['reminders:send'] = 'OK';
            \Illuminate\Support\Facades\Log::info('✅ Verificação de lembretes realizada');
        } catch (\Exception $e) {
            $output['reminders:send'] = 'ERROR: ' . $e->getMessage();
            \Illuminate\Support\Facades\Log::error('❌ Erro ao verificar lembretes: ' . $e->getMessage());
        }
        
        // 6. Webhooks - Executar uma vez por dia a partir das 10:00
        $webhookCacheKey = 'webhook_expiring_sent_' . now()->format('Y-m-d');
        
        if (now()->format('H') >= 10 && !\Illuminate\Support\Facades\Cache::has($webhookCacheKey)) {
        // Marca como executado ANTES para evitar duplicatas em caso de falha parcial
        \Illuminate\Support\Facades\Cache::put($webhookCacheKey, true, now()->endOfDay());
        
        try {
        \Illuminate\Support\Facades\Artisan::call('webhook:send-expiring-invoices');
        $output['webhook:send-expiring-invoices'] = 'OK (executado às 10:00)';
        \Illuminate\Support\Facades\Log::info('✅ Webhook de faturas enviado');
        } catch (\Exception $e) {
        $output['webhook:send-expiring-invoices'] = 'ERROR: ' . $e->getMessage();
        \Illuminate\Support\Facades\Log::error('❌ Erro ao enviar webhook faturas: ' . $e->getMessage());
        }
        
        try {
        \Illuminate\Support\Facades\Artisan::call('webhook:send-expiring-estimates');
        $output['webhook:send-expiring-estimates'] = 'OK (executado às 10:00)';
        \Illuminate\Support\Facades\Log::info('✅ Webhook de orçamentos enviado');
        } catch (\Exception $e) {
        $output['webhook:send-expiring-estimates'] = 'ERROR: ' . $e->getMessage();
        \Illuminate\Support\Facades\Log::error('❌ Erro ao enviar webhook orçamentos: ' . $e->getMessage());
        }
        } else {
        $output['webhook:send-expiring-invoices'] = 'PULADO (próxima execução às 10:00)';
        $output['webhook:send-expiring-estimates'] = 'PULADO (próxima execução às 10:00)';
        }
        
        return response()->json([
            'success' => true,
            'message' => 'Cron executado com sucesso',
            'timestamp' => now()->format('Y-m-d H:i:s'),
            'commands' => $output,
        ]);
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\Log::error('❌ Erro geral ao executar cron: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Erro: ' . $e->getMessage(),
        ], 500);
    }
});

// Auth routes
Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])->name('home');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login');  // P1.1: Rate limit login

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:register');  // P1.5: Rate limit register

    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendReset'])
        ->middleware('throttle:forgot-password');  // P1.1: Rate limit forgot password

    // Exibe página de redefinição (link enviado por e-mail aponta para esta rota)
    Route::get('/reset-password', function (Request $request) {
        return Inertia::render('auth/ResetPassword', [
            'token' => $request->token,
            'email' => $request->email,
        ]);
    })->name('password.reset');

    // Rota que processa a redefinição de senha
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// Dashboard (protected)
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('auth')->name('dashboard');

// Security Dashboard (admin only)
Route::middleware(['auth'])->group(function () {
    Route::prefix('admin')->name('admin.')->group(function () {
        // Security page (Vue component)
        Route::get('/security', [SecurityDashboardController::class, 'securityPage'])->name('security');
        // API endpoints
        Route::get('/login-attempts', [SecurityDashboardController::class, 'attempts'])->name('login_attempts');
        Route::post('/security/unlock-account', [SecurityDashboardController::class, 'unlockAccount'])->name('security.unlock');
        Route::post('/security/block-ip', [SecurityDashboardController::class, 'blockIP'])->name('security.block-ip');
        Route::post('/security/clear-attempts', [SecurityDashboardController::class, 'clearAttempts'])->name('security.clear');
        Route::get('/security/export', [SecurityDashboardController::class, 'exportReport'])->name('security.export');
    });
});

// logout
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Debug route for estimates
Route::get('/debug/estimate/{id}', function ($id) {
    $estimate = \App\Models\Estimate::with(['estimateItems', 'company', 'lead'])->find($id);

    if (!$estimate) {
        return response()->json(['error' => 'Estimate not found'], 404);
    }

    return response()->json([
        'estimate_id' => $estimate->id,
        'estimate_items_count' => $estimate->estimateItems->count(),
        'estimate_items' => $estimate->estimateItems->toArray(),
        'estimate_data' => $estimate->toArray(),
    ]);
})->middleware('auth');

// Settings (profile pages)
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\PixSettingsController;

Route::middleware('auth')->group(function () {
    // Show profile settings page
    Route::get('/settings/profile', [SettingsController::class, 'edit'])->name('settings.profile');

    // Update profile (form submits PATCH)
    Route::patch('/settings/profile', [SettingsController::class, 'update'])->name('settings.profile.update');
    // Password page
    Route::get('/settings/password', [SettingsController::class, 'password'])->name('settings.password');
    Route::patch('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password.update');

    // PIX settings
    Route::get('/settings/pix', [PixSettingsController::class, 'edit'])->name('settings.pix');
    Route::patch('/settings/pix', [PixSettingsController::class, 'update'])->name('settings.pix.update');

    // Delete account
    Route::post('/settings/delete-account', App\Http\Controllers\DeleteAccountController::class);
});

// Collaborator area: services and work pages
use App\Http\Controllers\Collaborator\ServiceController as CollaboratorServiceController;
use App\Http\Controllers\Collaborator\PaymentController as CollaboratorPaymentController;

Route::prefix('colab')->name('colab.')->middleware(['auth', 'admin_or_colab'])->group(function () {
    // Services listing
    Route::get('/services', [CollaboratorServiceController::class, 'index'])->name('services.index');
    Route::get('/services/{service}', [CollaboratorServiceController::class, 'show'])->name('services.show');
    Route::post('/services/{service}/assign', [CollaboratorServiceController::class, 'assign'])->name('services.assign');
    Route::post('/services/{service}/start', [CollaboratorServiceController::class, 'start'])->name('services.start');
    Route::post('/services/{service}/adjust', [CollaboratorServiceController::class, 'adjust'])->name('services.adjust');
    Route::post('/services/{service}/upload-file', [CollaboratorServiceController::class, 'uploadFile'])->name('services.upload-file');
    Route::post('/services/{service}/submit-delivery', [CollaboratorServiceController::class, 'submitDelivery'])->name('services.submit-delivery');
    Route::post('/services/{service}/submit-art', [CollaboratorServiceController::class, 'submitArt'])->name('services.submit-art');

    // Payments
    Route::get('/payments', [CollaboratorPaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments/request', [CollaboratorPaymentController::class, 'requestPayment'])->name('payments.request');
});

// API routes for status checking (services)
Route::prefix('api')->name('api.')->middleware(['auth'])->group(function () {
    Route::get('/services/{service}/status', [CollaboratorServiceController::class, 'checkStatus'])->name('services.status');
});

// Admin area: companies and users pages
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\CompanyController as AdminCompanyController;
use App\Http\Controllers\Admin\CompanyUserController as AdminCompanyUserController;
use App\Http\Controllers\Admin\ExpenseCategoryController;
use App\Http\Controllers\Admin\InvoiceAsaasController;
use App\Http\Controllers\Admin\InvoiceMercadopagoController;
use App\Http\Controllers\Admin\CompanyLogoController;
use App\Http\Controllers\Admin\Company\SocialController;
use App\Http\Controllers\Admin\Company\ColorController;
use App\Http\Controllers\Admin\Company\FontController;
use App\Http\Controllers\Admin\Company\CompetitorController;
use App\Http\Controllers\Admin\Company\CompanySiteController;
use App\Http\Controllers\CompanyKeyController;
use App\Http\Controllers\Admin\ServiceController;


// Route::get('/health-check', function () {
//     // Retorna texto simples para confirmar que o Laravel está ativo
//     return 'HEALTH CHECK OK';
// });
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    // Asaas link creation for invoice (admin)
    Route::post('/invoices/{invoice}/asaas/link', [InvoiceAsaasController::class, 'createLink'])
        ->name('admin.invoices.asaas.create_link');
    // Mercado Pago link creation for invoice (admin)
    Route::post('/invoices/{invoice}/mercadopago/link', [InvoiceMercadopagoController::class, 'createLink'])
        ->name('admin.invoices.mercadopago.create_link');
    // Mercado Pago transparent PIX (Orders API - no redirect)
    Route::post('/invoices/{invoice}/mercadopago/pix-transparent', [InvoiceMercadopagoController::class, 'createPixTransparent'])
        ->name('admin.invoices.mercadopago.pix_transparent');
    // Users listing page (expects Inertia view handled in controller)
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    // Create user page (frontend route used by the "Novo" button)
    Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
    // Store new user
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    // Search user by email/phone (DEVE vir antes das rotas com parâmetros)
    Route::get('/users/search', [AdminUserController::class, 'search'])->name('users.search');
    // View user page
    Route::get('/users/{user}/view', [AdminUserController::class, 'edit'])->name('users.view');
    // API: list companies linked to this user (JSON)
    Route::get('/users/{user}/companies/json', [AdminCompanyUserController::class, 'apiCompaniesByUser'])->name('users.companies.json');
    // Update user
    Route::patch('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
    // Toggle user status (POST)
    Route::post('/users/{user}/toggle', [AdminUserController::class, 'toggle'])->name('users.toggle');

    // Collaborators (admin and colab roles only)
    Route::get('/collaborators', [\App\Http\Controllers\Admin\CollaboratorController::class, 'index'])->name('collaborators.index');
    Route::get('/collaborators/create', [\App\Http\Controllers\Admin\CollaboratorController::class, 'create'])->name('collaborators.create');
    Route::post('/collaborators', [\App\Http\Controllers\Admin\CollaboratorController::class, 'store'])->name('collaborators.store');
    // JSON endpoint for collaborators list (returns admin and colab users as JSON)
    Route::get('/collaborators/json', [\App\Http\Controllers\Admin\CollaboratorController::class, 'listJson'])->name('collaborators.json');
    Route::get('/collaborators/{user}/view', [\App\Http\Controllers\Admin\CollaboratorController::class, 'show'])->name('collaborators.show');
    Route::patch('/collaborators/{user}', [\App\Http\Controllers\Admin\CollaboratorController::class, 'update'])->name('collaborators.update');
    Route::post('/collaborators/{user}/toggle', [\App\Http\Controllers\Admin\CollaboratorController::class, 'toggle'])->name('collaborators.toggle');
    // Collaborator Expenses (mirror of company expenses)
    Route::get('/collaborators/{user}/expenses', [\App\Http\Controllers\Admin\CollaboratorController::class, 'expenses'])->name('collaborators.expenses');

    // Collaborator Earnings (Ganhos)
    Route::get('/collaborators/{user}/earnings', [\App\Http\Controllers\Admin\ColabPaymentController::class, 'index'])->name('collaborators.earnings');
    Route::post('/collaborators/{user}/earnings', [\App\Http\Controllers\Admin\ColabPaymentController::class, 'store'])->name('collaborators.earnings.store');
    Route::patch('/collaborators/{user}/earnings/{payment}', [\App\Http\Controllers\Admin\ColabPaymentController::class, 'update'])->name('collaborators.earnings.update');
    Route::delete('/collaborators/{user}/earnings/{payment}', [\App\Http\Controllers\Admin\ColabPaymentController::class, 'destroy'])->name('collaborators.earnings.destroy');
    Route::post('/collaborators/{user}/earnings/request-payment', [\App\Http\Controllers\Admin\ColabPaymentController::class, 'requestPayment'])->name('collaborators.earnings.request');

    // Collaborator Payment Settings (Configuração de Pagamento)
    Route::get('/collaborators/{user}/payment-settings', [\App\Http\Controllers\Admin\ColabUserPaymentSettingsController::class, 'index'])->name('collaborators.payment-settings');
    Route::post('/collaborators/{user}/payment-settings', [\App\Http\Controllers\Admin\ColabUserPaymentSettingsController::class, 'update'])->name('collaborators.payment-settings.update');

    // Companies listing page
    Route::get('/companies', [AdminCompanyController::class, 'index'])->name('companies.index');
    // (optional) create company page
    Route::get('/companies/create', [AdminCompanyController::class, 'create'])->name('companies.create');
    // Store new company
    Route::post('/companies', [AdminCompanyController::class, 'store'])->name('companies.store');
    // Edit company page
    Route::get('/companies/{company}/edit', [AdminCompanyController::class, 'edit'])->name('companies.edit');
    // Update company
    Route::patch('/companies/{company}', [AdminCompanyController::class, 'update'])->name('companies.update');
    // View company pages
    Route::get('/companies/{company}/view', [AdminCompanyController::class, 'view'])->name('companies.view');
    Route::get('/companies/{company}/team', [AdminCompanyController::class, 'team'])->name('companies.team');
    Route::get('/companies/{company}/estimates', [AdminCompanyController::class, 'estimates'])->name('companies.estimates');
    Route::get('/companies/{company}/invoices', [AdminCompanyController::class, 'invoices'])->name('companies.invoices');
    Route::get('/companies/{company}/subscriptions', [AdminCompanyController::class, 'subscriptions'])->name('companies.subscriptions');
    Route::get('/companies/{company}/expenses', [AdminCompanyController::class, 'expenses'])->name('companies.expenses');
    Route::get('/companies/{company}/reminders', [AdminCompanyController::class, 'reminders'])->name('companies.reminders');
    Route::post('/companies/{company}/reminders', [AdminCompanyController::class, 'storeReminder'])->name('companies.reminders.store');
    Route::get('/companies/{company}/notes', [AdminCompanyController::class, 'notes'])->name('companies.notes');
    Route::post('/companies/{company}/notes', [AdminCompanyController::class, 'storeNote'])->name('companies.notes.store');
    // Toggle company status
    Route::post('/companies/{company}/toggle', [AdminCompanyController::class, 'toggle'])->name('companies.toggle');

    // Company Users Management
    Route::get('/companies/{company}/users', [AdminCompanyUserController::class, 'index'])->name('companies.users.index');
    // API JSON list for company users (used by team view)
    Route::get('/companies/{company}/users/json', [AdminCompanyUserController::class, 'apiList'])->name('companies.users.json');
    Route::get('/companies/{company}/users/create', [AdminCompanyUserController::class, 'create'])->name('companies.users.create');
    Route::post('/companies/{company}/users', [AdminCompanyUserController::class, 'store'])->name('companies.users.store');
    Route::get('/companies/{company}/users/{user}/edit', [AdminCompanyUserController::class, 'edit'])->name('companies.users.edit');
    Route::patch('/companies/{company}/users/{user}', [AdminCompanyUserController::class, 'update'])->name('companies.users.update');
    Route::delete('/companies/{company}/users/{user}', [AdminCompanyUserController::class, 'destroy'])->name('companies.users.destroy');

    // Company Logos Management
    Route::get('/companies/{company}/logos', [CompanyLogoController::class, 'index'])->name('companies.logos.index');
    Route::post('/companies/{company}/logos', [CompanyLogoController::class, 'store'])->name('companies.logos.store');
    Route::post('/companies/{company}/logos/delete', [CompanyLogoController::class, 'deleteFile'])->name('companies.logos.delete');
    Route::get('/companies/{company}/logos/debug', function ($company) {
        return Inertia::render('admin/company/logos/debug', [
            'company' => \App\Models\Company::findOrFail($company),
        ]);
    })->name('companies.logos.debug');

    // Company Social Media Management
    Route::get('/companies/{company}/socials', [SocialController::class, 'show'])->name('companies.socials.show');
    Route::post('/companies/{company}/socials', [SocialController::class, 'update'])->name('companies.socials.update');

    // Company Colors Management
    Route::get('/companies/{company}/colors', [ColorController::class, 'show'])->name('companies.colors.show');
    Route::post('/companies/{company}/colors', [ColorController::class, 'store'])->name('companies.colors.store');
    Route::patch('/companies/{company}/colors/{color}', [ColorController::class, 'update'])->name('companies.colors.update');
    Route::delete('/companies/{company}/colors/{color}', [ColorController::class, 'destroy'])->name('companies.colors.destroy');

    // Company Fonts Management
    Route::get('/companies/{company}/fonts', [FontController::class, 'show'])->name('companies.fonts.show');
    Route::post('/companies/{company}/fonts', [FontController::class, 'store'])->name('companies.fonts.store');
    Route::patch('/companies/{company}/fonts/{font}', [FontController::class, 'update'])->name('companies.fonts.update');
    Route::delete('/companies/{company}/fonts/{font}', [FontController::class, 'destroy'])->name('companies.fonts.destroy');

    // Company Competitors Management
    Route::get('/companies/{company}/competitors', [CompetitorController::class, 'show'])->name('companies.competitors.show');
    Route::post('/companies/{company}/competitors', [CompetitorController::class, 'store'])->name('companies.competitors.store');
    Route::patch('/companies/{company}/competitors/{competitor}', [CompetitorController::class, 'update'])->name('companies.competitors.update');
    Route::delete('/companies/{company}/competitors/{competitor}', [CompetitorController::class, 'destroy'])->name('companies.competitors.destroy');

    // Company Site Management
    Route::get('/companies/{company}/site', [CompanySiteController::class, 'index'])->name('companies.site.index');
    Route::post('/companies/{company}/site', [CompanySiteController::class, 'store'])->name('companies.site.store');
    Route::patch('/companies/{company}/site/{site}', [CompanySiteController::class, 'update'])->name('companies.site.update');

    // Quick Link Routes
    Route::get('/company-users/search-users', [AdminCompanyUserController::class, 'search'])->name('company-users.search');
    Route::get('/company-users/search-companies', [AdminCompanyUserController::class, 'searchCompanies'])->name('company-users.search-companies');
    Route::post('/company-users/quick-link', [AdminCompanyUserController::class, 'quickLink'])->name('company-users.quick-link');

    // Expense Categories management
    Route::get('/expenses/categories', [ExpenseCategoryController::class, 'index'])->name('expenses.categories.index');
    Route::get('/expenses/categories/json', [ExpenseCategoryController::class, 'listJson'])->name('expenses.categories.json');
    Route::post('/expenses/categories', [ExpenseCategoryController::class, 'store'])->name('expenses.categories.store');
    Route::delete('/expenses/categories/{category}', [ExpenseCategoryController::class, 'destroy'])->name('expenses.categories.destroy');

    // Expenses management (permitir admin e colab)
    Route::get('/expenses', [\App\Http\Controllers\Admin\ExpenseController::class, 'index'])
        ->withoutMiddleware('admin')->middleware('admin_or_colab')->name('expenses.index');
    Route::get('/expenses/create', [\App\Http\Controllers\Admin\ExpenseController::class, 'create'])
        ->withoutMiddleware('admin')->middleware('admin_or_colab')->name('expenses.create');
    Route::post('/expenses', [\App\Http\Controllers\Admin\ExpenseController::class, 'store'])
        ->withoutMiddleware('admin')->middleware('admin_or_colab')->name('expenses.store');
    Route::get('/expenses/{expense}/view', [\App\Http\Controllers\Admin\ExpenseController::class, 'edit'])
        ->withoutMiddleware('admin')->middleware('admin_or_colab')->name('expenses.view');
    Route::get('/expenses/{expense}/edit', [\App\Http\Controllers\Admin\ExpenseController::class, 'edit'])
        ->withoutMiddleware('admin')->middleware('admin_or_colab')->name('expenses.edit');
    Route::patch('/expenses/{expense}', [\App\Http\Controllers\Admin\ExpenseController::class, 'update'])
        ->withoutMiddleware('admin')->middleware('admin_or_colab')->name('expenses.update');
    Route::delete('/expenses/{expense}', [\App\Http\Controllers\Admin\ExpenseController::class, 'destroy'])
        ->withoutMiddleware('admin')->middleware('admin_or_colab')->name('expenses.destroy');

    // Unlink collaborator payment from expense
    Route::delete('/expenses/{expense}/colab-payments/{colabPayment}', [\App\Http\Controllers\Admin\ExpenseColabLinkController::class, 'detach'])
        ->withoutMiddleware('admin')->middleware('admin_or_colab')->name('expenses.colab-payments.detach');

    // Expense Payments management
    Route::post('/expenses/{expense}/payments', [\App\Http\Controllers\Admin\ExpensePaymentController::class, 'store'])
        ->withoutMiddleware('admin')->middleware('admin_or_colab')->name('expenses.payments.store');
    Route::patch('/expenses/{expense}/payments/{payment}', [\App\Http\Controllers\Admin\ExpensePaymentController::class, 'update'])
        ->withoutMiddleware('admin')->middleware('admin_or_colab')->name('expenses.payments.update');
    Route::delete('/expenses/{expense}/payments/{payment}', [\App\Http\Controllers\Admin\ExpensePaymentController::class, 'destroy'])
        ->withoutMiddleware('admin')->middleware('admin_or_colab')->name('expenses.payments.destroy');

    // Financial Reports
    Route::get('/reports', [\App\Http\Controllers\Admin\ReportsController::class, 'index'])->name('reports.index');

    // Financial Statement
    Route::get('/finances/statement', [\App\Http\Controllers\Admin\FinancialStatementController::class, 'index'])->name('finances.statement');
    Route::get('/finances/statement/json', [\App\Http\Controllers\Admin\FinancialStatementController::class, 'listJson'])->name('finances.statement.json');

    // Admin Invoices
    Route::get('/invoices', [\App\Http\Controllers\Admin\InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/create', [\App\Http\Controllers\Admin\InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/invoices', [\App\Http\Controllers\Admin\InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/invoices/{invoice}/edit', [\App\Http\Controllers\Admin\InvoiceController::class, 'edit'])->name('invoices.edit');
    Route::get('/invoices/{invoice}', [\App\Http\Controllers\Admin\InvoiceController::class, 'show'])->name('invoices.show');
    Route::patch('/invoices/{invoice}', [\App\Http\Controllers\Admin\InvoiceController::class, 'update'])->name('invoices.update');
    // Estimates (orçamentos) - similar to invoices but with expiry_date and accept action
    Route::get('/estimates', [\App\Http\Controllers\Admin\EstimateController::class, 'index'])->name('estimates.index');
    Route::get('/estimates/create', [\App\Http\Controllers\Admin\EstimateController::class, 'create'])->name('estimates.create');
    Route::post('/estimates', [\App\Http\Controllers\Admin\EstimateController::class, 'store'])->name('estimates.store');
    // Edit estimate page (admin)
    Route::get('/estimates/{estimate}/edit', [\App\Http\Controllers\Admin\EstimateController::class, 'edit'])->name('estimates.edit');
    Route::patch('/estimates/{estimate}', [\App\Http\Controllers\Admin\EstimateController::class, 'update'])->name('estimates.update');
    Route::post('/estimates/{estimate}/accept', [\App\Http\Controllers\Admin\EstimateController::class, 'accept'])->name('estimates.accept');
    Route::get('/estimates/{estimate}/accept-form', [\App\Http\Controllers\Admin\EstimateController::class, 'acceptForm'])->name('estimates.accept-form');
    Route::post('/estimates/{estimate}/accept-with-data', [\App\Http\Controllers\Admin\EstimateController::class, 'acceptWithData'])->name('estimates.accept-with-data');
    Route::post('/estimates/{estimate}/generate-invoice', [\App\Http\Controllers\Admin\EstimateController::class, 'generateInvoice'])->name('estimates.generate-invoice');
    // Allow deleting estimates from admin UI
    Route::delete('/estimates/{estimate}', [\App\Http\Controllers\Admin\EstimateController::class, 'destroy'])->name('estimates.destroy');
    Route::delete('/invoices/{invoice}', [\App\Http\Controllers\Admin\InvoiceController::class, 'destroy'])->name('invoices.destroy');
    Route::post('/invoices/{invoice}/cancel', [\App\Http\Controllers\Admin\InvoiceController::class, 'cancel'])->name('invoices.cancel');
    Route::get('/invoices/{invoice}/payments', [\App\Http\Controllers\Admin\InvoiceController::class, 'payments'])->name('invoices.payments');

    // Services (50/50 Invoice System)
    Route::get('/services/json', [\App\Http\Controllers\Admin\ServiceController::class, 'jsonList'])->name('services.json');
    Route::get('/services/{service}', [\App\Http\Controllers\Admin\ServiceController::class, 'show'])->name('services.show');
    Route::get('/services', [\App\Http\Controllers\Admin\ServiceController::class, 'index'])->name('services.index');
    Route::get('/services/create', [\App\Http\Controllers\Admin\ServiceController::class, 'create'])->name('services.create');
    Route::post('/services', [\App\Http\Controllers\Admin\ServiceController::class, 'store'])->name('services.store');
    Route::get('/services/{service}/edit', [\App\Http\Controllers\Admin\ServiceController::class, 'edit'])->name('services.edit');
    Route::post('/services/{service}/attach-invoice', [\App\Http\Controllers\Admin\ServiceController::class, 'attachInvoice'])->name('services.attach-invoice');
    Route::post('/services/{service}/complete', [\App\Http\Controllers\Admin\ServiceController::class, 'complete'])->name('services.complete');
    Route::post('/services/{service}/cancel', [\App\Http\Controllers\Admin\ServiceController::class, 'cancel'])->name('services.cancel');
    Route::post('/invoices/{invoice}/payments', [\App\Http\Controllers\Admin\InvoicePaymentController::class, 'store'])->name('invoices.payments.store');
    // Cancelar assinatura infinita
    Route::post('/invoices/{invoice}/cancel-subscription', [\App\Http\Controllers\Admin\InvoiceController::class, 'cancelSubscription'])->name('invoices.cancel-subscription');
    // Reenviar webhooks
    Route::post('/invoices/{invoice}/resend-webhook', [\App\Http\Controllers\Admin\InvoiceController::class, 'resendWebhook'])->name('invoices.resend-webhook');
    Route::post('/estimates/{estimate}/resend-webhook', [\App\Http\Controllers\Admin\EstimateController::class, 'resendWebhook'])->name('estimates.resend-webhook');
    // Asaas payment link creation for invoice
    // Route::post('/invoices/{invoice}/pay/link', [\App\Http\Controllers\Admin\InvoiceAsaasController::class, 'createLink'])->name('invoices.pay.link');
    // Route::post('/invoices/{invoice}/pay/link', [\App\Http\Controllers\Admin\InvoiceAsaasController::class, 'createLink'])
    //     ->name('invoices.pay.link')
    //     ->where('invoice', '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}|[a-f0-9]{32}'); // UUID v4 ou Hash

    // Payments management
    Route::get('/payments', [\App\Http\Controllers\Admin\InvoicePaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/create', [\App\Http\Controllers\Admin\InvoicePaymentController::class, 'create'])->name('payments.create');
    Route::get('/payments/{invoice}/create', [\App\Http\Controllers\Admin\InvoicePaymentController::class, 'createFromInvoice'])->name('payments.createFromInvoice');
    Route::post('/payments', [\App\Http\Controllers\Admin\InvoicePaymentController::class, 'store'])->name('payments.store');
    Route::get('/payments/{payment}', [\App\Http\Controllers\Admin\InvoicePaymentController::class, 'show'])->name('payments.show');
    Route::get('/payments/{payment}/edit', [\App\Http\Controllers\Admin\InvoicePaymentController::class, 'edit'])->name('payments.edit');
    Route::patch('/payments/{payment}', [\App\Http\Controllers\Admin\InvoicePaymentController::class, 'update'])->name('payments.update');
    Route::delete('/payments/{payment}', [\App\Http\Controllers\Admin\InvoicePaymentController::class, 'destroy'])->name('payments.destroy');

    // Leads (CRM simples)
    Route::get('/leads', [\App\Http\Controllers\Admin\LeadController::class, 'index'])->name('leads.index');
    Route::get('/leads/kanban', [\App\Http\Controllers\Admin\LeadController::class, 'kanban'])->name('leads.kanban');
    Route::get('/leads/{lead}/show', [\App\Http\Controllers\Admin\LeadController::class, 'show'])->name('leads.show');
    Route::get('/leads/{lead}/company', [\App\Http\Controllers\Admin\LeadController::class, 'company'])->name('leads.company');
    Route::get('/leads/{lead}/estimates', [\App\Http\Controllers\Admin\LeadController::class, 'estimates'])->name('leads.estimates');
    Route::get('/leads/{lead}/invoices', [\App\Http\Controllers\Admin\LeadController::class, 'invoices'])->name('leads.invoices');
    Route::get('/leads/{lead}/reminders', [\App\Http\Controllers\Admin\LeadController::class, 'reminders'])->name('leads.reminders');
    Route::post('/leads/{lead}/reminders', [\App\Http\Controllers\Admin\LeadController::class, 'storeReminder'])->name('leads.reminders.store');
    Route::get('/leads/{lead}/historical', [\App\Http\Controllers\Admin\LeadController::class, 'historical'])->name('leads.historical');
    Route::post('/leads', [\App\Http\Controllers\Admin\LeadController::class, 'store'])->name('leads.store');
    Route::patch('/leads/{lead}', [\App\Http\Controllers\Admin\LeadController::class, 'update'])->name('leads.update');
    Route::delete('/leads/{lead}', [\App\Http\Controllers\Admin\LeadController::class, 'destroy'])->name('leads.destroy');
    Route::post('/leads/{lead}/move', [\App\Http\Controllers\Admin\LeadController::class, 'move'])->name('leads.move');
    Route::post('/leads/{lead}/convert', [\App\Http\Controllers\Admin\LeadController::class, 'convert'])->name('leads.convert');
    Route::post('/leads/check-duplicates', [\App\Http\Controllers\Admin\LeadController::class, 'checkDuplicates'])->name('leads.check-duplicates');
    Route::post('/leads/check-company-duplicates', [\App\Http\Controllers\Admin\LeadController::class, 'checkCompanyDuplicates'])->name('leads.check-company-duplicates');
    
    // Reminders
    Route::get('/reminders/{reminder}/edit', [\App\Http\Controllers\Admin\LeadController::class, 'editReminder'])->name('reminders.edit');
    Route::put('/reminders/{reminder}', [\App\Http\Controllers\Admin\LeadController::class, 'updateReminder'])->name('reminders.update');
    Route::delete('/reminders/{reminder}', [\App\Http\Controllers\Admin\LeadController::class, 'destroyReminder'])->name('reminders.destroy');
    
    // Notes
    Route::get('/leads/{lead}/notes', [\App\Http\Controllers\Admin\LeadController::class, 'notes'])->name('leads.notes');
    Route::post('/leads/{lead}/notes', [\App\Http\Controllers\Admin\LeadController::class, 'storeNote'])->name('leads.notes.store');
    Route::get('/notes/{note}/edit', [\App\Http\Controllers\Admin\LeadController::class, 'editNote'])->name('notes.edit');
    Route::put('/notes/{note}', [\App\Http\Controllers\Admin\LeadController::class, 'updateNote'])->name('notes.update');
    Route::delete('/notes/{note}', [\App\Http\Controllers\Admin\LeadController::class, 'destroyNote'])->name('notes.destroy');
    
    // Lead Stages management
    Route::get('/leads/stages', [\App\Http\Controllers\Admin\LeadStageController::class, 'index'])->name('leads.stages.index');
    Route::post('/leads/stages', [\App\Http\Controllers\Admin\LeadStageController::class, 'store'])->name('leads.stages.store');
    Route::patch('/leads/stages/{stage}', [\App\Http\Controllers\Admin\LeadStageController::class, 'update'])->name('leads.stages.update');
    Route::delete('/leads/stages/{stage}', [\App\Http\Controllers\Admin\LeadStageController::class, 'destroy'])->name('leads.stages.destroy');
    Route::post('/leads/stages/reorder', [\App\Http\Controllers\Admin\LeadStageController::class, 'reorder'])->name('leads.stages.reorder');
    // Lead Sources (Fontes) management
    Route::get('/leads/sources', [\App\Http\Controllers\Admin\LeadSourceController::class, 'index'])->name('leads.sources.index');
    Route::post('/leads/sources', [\App\Http\Controllers\Admin\LeadSourceController::class, 'store'])->name('leads.sources.store');
    Route::patch('/leads/sources/{source}', [\App\Http\Controllers\Admin\LeadSourceController::class, 'update'])->name('leads.sources.update');
    Route::delete('/leads/sources/{source}', [\App\Http\Controllers\Admin\LeadSourceController::class, 'destroy'])->name('leads.sources.destroy');
    Route::post('/leads/sources/reorder', [\App\Http\Controllers\Admin\LeadSourceController::class, 'reorder'])->name('leads.sources.reorder');

    // Admin Financial Settings (Taxa / Items / Group Invoice) - placeholders
    Route::get('/taxa', [\App\Http\Controllers\Admin\TaxaController::class, 'index'])->name('taxa.index');
    Route::get('/items', [\App\Http\Controllers\Admin\ItemController::class, 'index'])->name('items.index');
    Route::get('/items_categories', [\App\Http\Controllers\Admin\GroupInvoiceController::class, 'index'])->name('items_categories.index');
    Route::get('/coupons', [\App\Http\Controllers\Admin\CouponController::class, 'index'])->name('coupons.index');

    // JSON / API endpoints for admin financial settings
    Route::get('/taxa/json', [\App\Http\Controllers\Admin\TaxaController::class, 'listJson'])->name('taxa.json');
    Route::post('/taxa', [\App\Http\Controllers\Admin\TaxaController::class, 'store'])->name('taxa.store');
    Route::put('/taxa/{taxa}', [\App\Http\Controllers\Admin\TaxaController::class, 'update'])->name('taxa.update');
    Route::delete('/taxa/{taxa}', [\App\Http\Controllers\Admin\TaxaController::class, 'destroy'])->name('taxa.destroy');

    // Service Art Models Routes
    Route::get('/service-art-models', [\App\Http\Controllers\Admin\ServiceArtModelController::class, 'index'])->name('service-art-models.index');
    Route::get('/service-art-models/json', [\App\Http\Controllers\Admin\ServiceArtModelController::class, 'listJson'])->name('service-art-models.json');
    Route::post('/service-art-models', [\App\Http\Controllers\Admin\ServiceArtModelController::class, 'store'])->name('service-art-models.store');
    Route::put('/service-art-models/{serviceArtModel}', [\App\Http\Controllers\Admin\ServiceArtModelController::class, 'update'])->name('service-art-models.update');
    Route::delete('/service-art-models/{serviceArtModel}', [\App\Http\Controllers\Admin\ServiceArtModelController::class, 'destroy'])->name('service-art-models.destroy');

    Route::get('/items/json', [\App\Http\Controllers\Admin\ItemController::class, 'listJson'])->name('items.json');
    Route::post('/items', [\App\Http\Controllers\Admin\ItemController::class, 'store'])->name('items.store');
    Route::delete('/items/{item}', [\App\Http\Controllers\Admin\ItemController::class, 'destroy'])->name('items.destroy');

    Route::get('/items_categories/json', [\App\Http\Controllers\Admin\GroupInvoiceController::class, 'listJson'])->name('items_categories.json');
    Route::post('/items_categories', [\App\Http\Controllers\Admin\GroupInvoiceController::class, 'store'])->name('items_categories.store');
    Route::delete('/items_categories/{groupInvoice}', [\App\Http\Controllers\Admin\GroupInvoiceController::class, 'destroy'])->name('items_categories.destroy');

    Route::get('/coupons/json', [\App\Http\Controllers\Admin\CouponController::class, 'listJson'])->name('coupons.json');
    Route::post('/coupons', [\App\Http\Controllers\Admin\CouponController::class, 'store'])->name('coupons.store');
    Route::put('/coupons/{coupon}', [\App\Http\Controllers\Admin\CouponController::class, 'update'])->name('coupons.update');
    Route::delete('/coupons/{coupon}', [\App\Http\Controllers\Admin\CouponController::class, 'destroy'])->name('coupons.destroy');

    // Activity Logs (Settings)
    Route::get('/logs', [\App\Http\Controllers\Admin\ActivityLogController::class, 'index'])->name('admin.logs.index');
    Route::get('/logs/{id}/view', [\App\Http\Controllers\Admin\ActivityLogController::class, 'show'])->name('admin.logs.show');

    // Webhooks
    Route::get('/webhooks', [\App\Http\Controllers\Admin\WebhookController::class, 'index'])->name('admin.webhooks.index');
    Route::post('/webhooks', [\App\Http\Controllers\Admin\WebhookController::class, 'store'])->name('admin.webhooks.store');
    Route::get('/webhooks/{webhook}', [\App\Http\Controllers\Admin\WebhookController::class, 'show'])->name('admin.webhooks.show');
    Route::patch('/webhooks/{webhook}', [\App\Http\Controllers\Admin\WebhookController::class, 'update'])->name('admin.webhooks.update');

    // Cron / Schedule
    Route::get('/cron', [\App\Http\Controllers\Admin\CronController::class, 'index'])->name('admin.cron.index');
    Route::post('/cron/run', [\App\Http\Controllers\Admin\CronController::class, 'runManually'])->name('admin.cron.run');

    // Integration (API Tokens)
    Route::get('/integration', function () {
        $sources = \App\Models\LeadSource::select('id', 'name')->orderBy('name')->get();
        return \Inertia\Inertia::render('admin/webhooks/Integration', [
            'sources' => $sources
        ]);
    })->name('admin.integration.index');
    Route::post('/webhooks/{webhook}/test', [\App\Http\Controllers\Admin\WebhookController::class, 'test'])->name('admin.webhooks.test');
    Route::post('/webhooks/{webhook}/test-reminders', [\App\Http\Controllers\Admin\WebhookController::class, 'testReminders'])->name('admin.webhooks.test-reminders');
    Route::post('/webhooks/{webhook}/regenerate-secret', [\App\Http\Controllers\Admin\WebhookController::class, 'regenerateSecret'])->name('admin.webhooks.regenerate-secret');
    Route::post('/webhooks/{webhook}/reactivate', [\App\Http\Controllers\Admin\WebhookController::class, 'reactivate'])->name('admin.webhooks.reactivate');
    Route::get('/webhooks/{webhook}/logs', [\App\Http\Controllers\Admin\WebhookController::class, 'logs'])->name('admin.webhooks.logs');
    Route::post('/webhooks/logs/{log}/retry', [\App\Http\Controllers\Admin\WebhookController::class, 'retryLog'])->name('admin.webhook-logs.retry');
    Route::delete('/webhooks/{webhook}', [\App\Http\Controllers\Admin\WebhookController::class, 'destroy'])->name('admin.webhooks.destroy');
    
    // Manual webhook triggers
    Route::post('/webhooks/send-expiring-invoices', [\App\Http\Controllers\Admin\WebhookController::class, 'sendExpiringInvoicesManually'])->name('admin.webhooks.send-expiring-invoices');
    Route::post('/webhooks/send-expiring-estimates', [\App\Http\Controllers\Admin\WebhookController::class, 'sendExpiringEstimatesManually'])->name('admin.webhooks.send-expiring-estimates');

    // Payment Methods Config API
    Route::get('/api/payment-methods/{provider}', [\App\Http\Controllers\Admin\PaymentMethodsConfigController::class, 'show'])->name('api.payment-methods.show');
    Route::post('/api/payment-methods/{provider}', [\App\Http\Controllers\Admin\PaymentMethodsConfigController::class, 'store'])->name('api.payment-methods.store');
    Route::post('/api/payment-methods/{provider}/test', [\App\Http\Controllers\Admin\PaymentMethodsConfigController::class, 'test'])->name('api.payment-methods.test');

    // Mercado Pago Advanced Settings
    Route::post('/api/payment-methods/mercadopago/advanced', [\App\Http\Controllers\Admin\PaymentMethodsConfigController::class, 'saveMercadopagoAdvanced'])->name('api.payment-methods.mercadopago.advanced');

    // General Payment Settings API
    Route::get('/api/payment-settings/general', [\App\Http\Controllers\Admin\PaymentMethodsConfigController::class, 'getGeneralSettings'])->name('api.payment-settings.general');
    Route::post('/api/payment-settings/general', [\App\Http\Controllers\Admin\PaymentMethodsConfigController::class, 'storeGeneralSettings'])->name('api.payment-settings.general.store');

    // Payment Methods Settings
    Route::get('/settings/payment-methods', function () {
        return \Inertia\Inertia::render('admin/settings/PaymentMethods', [
            'env' => config('app.env'),
        ]);
    })->name('admin.settings.payment-methods');

    // Collaborators Payment Settings (Ganhos por Serviço)
    Route::get('/settings/collaborators-payments', [\App\Http\Controllers\Admin\ExpenseColabSettingsController::class, 'index'])->name('admin.settings.collaborators-payments');
    Route::post('/settings/collaborators-payments', [\App\Http\Controllers\Admin\ExpenseColabSettingsController::class, 'update'])->name('admin.settings.collaborators-payments.update');

    // Logos Management
    Route::get('/logos', [\App\Http\Controllers\Admin\LogoController::class, 'index'])->name('admin.logos.index');
    Route::get('/logos/create', [\App\Http\Controllers\Admin\LogoController::class, 'create'])->name('admin.logos.create');
    Route::post('/logos', [\App\Http\Controllers\Admin\LogoController::class, 'store'])->name('admin.logos.store');
    Route::get('/logos/{service}', [\App\Http\Controllers\Admin\LogoController::class, 'show'])->name('admin.logos.show');
    Route::get('/logos/{service}/edit', [\App\Http\Controllers\Admin\LogoController::class, 'edit'])->name('admin.logos.edit');
    Route::patch('/logos/{service}', [\App\Http\Controllers\Admin\LogoController::class, 'update'])->name('admin.logos.update');
    Route::post('/logos/{service}/assign-collaborator', [\App\Http\Controllers\Admin\LogoController::class, 'assignCollaborator'])->name('admin.logos.assign-collaborator');
    Route::post('/logos/{service}/reject', [\App\Http\Controllers\Admin\LogoController::class, 'reject'])->name('admin.logos.reject');
    Route::delete('/logos/{service}/reference-file', [\App\Http\Controllers\Admin\LogoController::class, 'removeReferenceFile'])->name('admin.logos.remove-reference-file');

    // Service Art Management
    Route::get('/arts', [\App\Http\Controllers\Admin\ServiceArtController::class, 'index'])->name('admin.arts.index');
    Route::get('/arts/create', [\App\Http\Controllers\Admin\ServiceArtController::class, 'create'])->name('admin.arts.create');
    Route::post('/arts', [\App\Http\Controllers\Admin\ServiceArtController::class, 'store'])->name('admin.arts.store');
    Route::get('/arts/{service}', [\App\Http\Controllers\Admin\ServiceArtController::class, 'show'])->name('admin.arts.show');
    Route::get('/arts/{service}/edit', [\App\Http\Controllers\Admin\ServiceArtController::class, 'edit'])->name('admin.arts.edit');
    Route::patch('/arts/{service}', [\App\Http\Controllers\Admin\ServiceArtController::class, 'update'])->name('admin.arts.update');
    Route::post('/arts/{service}/assign-collaborator', [\App\Http\Controllers\Admin\ServiceArtController::class, 'assignCollaborator'])->name('admin.arts.assign-collaborator');
    Route::post('/arts/{service}/reject', [\App\Http\Controllers\Admin\ServiceArtController::class, 'reject'])->name('admin.arts.reject');
    Route::delete('/arts/{service}/reference-file', [\App\Http\Controllers\Admin\ServiceArtController::class, 'removeReferenceFile'])->name('admin.arts.remove-reference-file');
});

// Company Keys (Credentials) Management
// These routes are ONLY for global admins
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/companies/{company}/keys', [CompanyKeyController::class, 'index'])->name('admin.companies.keys.index');
    Route::get('/companies/{company}/keys/create', [CompanyKeyController::class, 'create'])->name('admin.companies.keys.create');
    Route::post('/companies/{company}/keys', [CompanyKeyController::class, 'store'])->name('admin.companies.keys.store');
    Route::get('/companies/{company}/keys/{key}', [CompanyKeyController::class, 'show'])->name('admin.companies.keys.show');
    Route::get('/companies/{company}/keys/{key}/edit', [CompanyKeyController::class, 'edit'])->name('admin.companies.keys.edit');
    Route::patch('/companies/{company}/keys/{key}', [CompanyKeyController::class, 'update'])->name('admin.companies.keys.update');
    Route::delete('/companies/{company}/keys/{key}', [CompanyKeyController::class, 'destroy'])->name('admin.companies.keys.destroy');
    Route::post('/companies/{company}/keys/{key}/verify', [CompanyKeyController::class, 'verifyAndReveal'])->name('admin.companies.keys.verify');
    Route::post('/companies/{company}/keys/{key}/toggle', [CompanyKeyController::class, 'toggle'])->name('admin.companies.keys.toggle');
});

// Serve storage files (for development with php artisan serve on Windows)
Route::get('/storage/{path}', function ($path) {
    $file = storage_path('app/public/' . $path);

    if (!file_exists($file)) {
        abort(404);
    }

    return response()->file($file);
})->where('path', '.*');

// Public invoice view / pay
use App\Http\Controllers\Public\InvoiceController as PublicInvoiceController;
// ELA DEVE CHAMAR SEU MÉTODO ASAAS.
// Route::post('/invoices/{invoice:hash}/pay/link', [\App\Http\Controllers\Admin\InvoiceAsaasController::class, 'createLink'])
//     ->name('public.invoices.pay');
// Route::get('/invoices/{hash}', [PublicInvoiceController::class, 'show'])->name('public.invoices.show');
Route::get('/invoices/{invoice:hash}', [PublicInvoiceController::class, 'show'])->name('public.invoices.show');
// Public PIX Transparent payment generation (no auth required, but validates invoice hash)
Route::post('/invoices/{invoice:hash}/mercadopago/pix-transparent', [InvoiceMercadopagoController::class, 'createPixTransparent'])
    ->name('public.invoices.mercadopago.pix_transparent');
// Route::post('/invoices/{hash}/pay', [PublicInvoiceController::class, 'pay'])->name('public.invoices.pay');
//Route::post('/asaas/webhook/invoice', [InvoiceAsaasController::class, 'webhook']);

// A URL final será: /api/webhooks/asaas
// Route::post('/webhooks/asaas', [InvoiceAsaasController::class, 'webhook'])->name('api.webhooks.asaas');

// Public payment receipt
Route::get('/receipts/{hash}', [\App\Http\Controllers\Admin\InvoicePaymentController::class, 'receipt'])->name('public.receipts.show');

// Asaas webhook (public, no auth). Secure with shared secret header.
Route::post('/webhooks/asaas', [InvoiceAsaasController::class, 'webhook'])
    ->name('webhooks.asaas')
    ->withoutMiddleware(['web', 'auth']);

// Mercado Pago webhook (public, no auth)
Route::post('/webhooks/mercadopago', [InvoiceMercadopagoController::class, 'webhook'])
    ->name('webhooks.mercadopago')
    ->withoutMiddleware(['web', 'auth']);

// Public estimate view (reuses invoice public view for identical layout)
use App\Http\Controllers\Public\EstimateController as PublicEstimateController;

Route::get('/estimates/{hash}', [PublicEstimateController::class, 'show'])->name('public.estimates.show');
// Endpoint público para aceitar orçamento via hash (retorna popup data para preenchimento)
Route::post('/estimates/{hash}/accept', [PublicEstimateController::class, 'accept'])->name('public.estimates.accept');
// Endpoint para aceitar orçamento com dados de user+empresa (cria fatura e lead)
Route::post('/estimates/accept-with-data', [PublicEstimateController::class, 'acceptWithData'])->name('public.estimates.accept-with-data');

// API endpoint: get invoice hash from invoice_id (public, no auth needed)
Route::get('/api/invoices/{invoiceId}/hash', [PublicEstimateController::class, 'getInvoiceHash'])->name('api.invoices.hash');

// API endpoint: get invoice status for polling (public, lightning-fast)
Route::get('/api/invoices/{invoice:hash}/status', [PublicInvoiceController::class, 'getStatus'])->name('api.invoices.status');

// Backwards-compatibility: legacy frontend path for financeiro/orcamentos -> admin estimates
Route::middleware(['auth', 'admin'])->get('/financeiro/orcamentos', function () {
    return redirect('/admin/estimates');
});

// Backwards compatibility: redirect old /leads path to /admin/leads
Route::middleware(['auth', 'admin'])->get('/leads', function () {
    return redirect('/admin/leads');
});

// DEBUG: Check Inertia props being passed to auth pages
Route::get('/debug/version', function () {
    $versionInfo = \App\Services\VersionService::getVersionInfo();
    return response()->json([
        'version' => $versionInfo,
        'env' => config('app.env'),
        'git_check' => exec('git rev-list --count HEAD'),
        'shell_exec_available' => function_exists('shell_exec'),
        'disabled_functions' => ini_get('disable_functions'),
    ]);
})->name('debug.version');

// DEBUG: Inertia props for login
Route::get('/debug/inertia-props', function (\Illuminate\Http\Request $request) {
    $version = \App\Services\VersionService::getVersion();
    return response()->json([
        'app_version' => $version,
        'middleware_is_loaded' => true,
        'request_path' => $request->path(),
    ]);
})->name('debug.inertia-props');
