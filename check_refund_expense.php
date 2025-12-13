<?php
require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

use App\Models\Expense;

// Buscar uma despesa com status refund
$refundExpense = Expense::where('status', 'refund')->first();

if ($refundExpense) {
    echo "✅ Encontrado Expense com status REFUND:\n";
    echo "ID: {$refundExpense->id}\n";
    echo "Nome: {$refundExpense->name}\n";
    echo "Status: {$refundExpense->status}\n";
    echo "URL: /admin/expenses/{$refundExpense->id}/edit\n";
} else {
    echo "Nenhuma despesa com status 'refund' encontrada.\n";
    echo "\nUltimas despesas criadas:\n";
    Expense::latest()->take(5)->get()->each(function ($e) {
        echo "ID: {$e->id}, Status: {$e->status}, Nome: {$e->name}\n";
    });
}
?>
