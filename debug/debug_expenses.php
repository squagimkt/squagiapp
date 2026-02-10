<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use App\Models\Expense;

$user = User::first();
$companyIds = $user->companies->pluck('id');

$userExpenses = Expense::whereIn('company_id', $companyIds)->where('status', 'paid')->get();
echo 'Despesas PAGAS da empresa do usuário: ' . $userExpenses->count() . "\n";
foreach ($userExpenses as $exp) {
    echo '  - ID: ' . $exp->id . ', Company: ' . $exp->company_id . ', Valor: ' . $exp->value . "\n";
}
