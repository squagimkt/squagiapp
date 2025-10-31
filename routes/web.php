<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;

Route::get('/', function () {
    return Inertia::render('auth/Login');
})->name('home');

// Auth routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendReset'])->name('password.email');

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

// logout
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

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

// Admin area: companies and users pages
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\CompanyController as AdminCompanyController;
use App\Http\Controllers\Admin\CompanyUserController as AdminCompanyUserController;
use App\Http\Controllers\Admin\ExpenseCategoryController;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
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
    Route::get('/collaborators/{user}/view', [\App\Http\Controllers\Admin\CollaboratorController::class, 'show'])->name('collaborators.show');
    Route::patch('/collaborators/{user}', [\App\Http\Controllers\Admin\CollaboratorController::class, 'update'])->name('collaborators.update');
    Route::post('/collaborators/{user}/toggle', [\App\Http\Controllers\Admin\CollaboratorController::class, 'toggle'])->name('collaborators.toggle');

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
    Route::get('/companies/{company}/expenses', [AdminCompanyController::class, 'expenses'])->name('companies.expenses');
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
    
    // Expense Payments management
    Route::post('/expenses/{expense}/payments', [\App\Http\Controllers\Admin\ExpensePaymentController::class, 'store'])
        ->withoutMiddleware('admin')->middleware('admin_or_colab')->name('expenses.payments.store');
    Route::patch('/expenses/{expense}/payments/{payment}', [\App\Http\Controllers\Admin\ExpensePaymentController::class, 'update'])
        ->withoutMiddleware('admin')->middleware('admin_or_colab')->name('expenses.payments.update');
    Route::delete('/expenses/{expense}/payments/{payment}', [\App\Http\Controllers\Admin\ExpensePaymentController::class, 'destroy'])
        ->withoutMiddleware('admin')->middleware('admin_or_colab')->name('expenses.payments.destroy');

    // Reports
    Route::get('/reports', function () {
        return \Inertia\Inertia::render('admin/reports/index');
    })->name('reports.index');
});

// Serve storage files (for development with php artisan serve on Windows)
Route::get('/storage/{path}', function ($path) {
    $file = storage_path('app/public/' . $path);
    
    if (!file_exists($file)) {
        abort(404);
    }
    
    return response()->file($file);
})->where('path', '.*');
