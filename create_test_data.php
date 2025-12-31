#!/usr/bin/env php
<?php

/**
 * Script para verificar e criar dados de teste para o gráfico
 * Uso: php artisan tinker < create_test_data.php
 */

// Verificar quantas faturas e despesas existem
$invoiceCount = App\Models\Invoice::count();
$expenseCount = App\Models\Expense::count();

echo "📊 Status do Banco de Dados:\n";
echo "   Faturas: $invoiceCount\n";
echo "   Despesas: $expenseCount\n";

if ($invoiceCount == 0 || $expenseCount == 0) {
    echo "\n⚠️  Sem dados suficientes para o gráfico!\n";
    echo "    Criando dados de teste...\n\n";
    
    // Obter primeira empresa
    $company = App\Models\Company::first();
    if (!$company) {
        echo "❌ Nenhuma empresa encontrada. Crie uma empresa primeiro.\n";
        exit(1);
    }
    
    echo "✅ Usando empresa: {$company->name}\n\n";
    
    // Obter primeiro usuário
    $user = App\Models\User::where('company_id', $company->id)->first();
    if (!$user) {
        echo "❌ Nenhum usuário encontrado para esta empresa.\n";
        exit(1);
    }
    
    // Criar 12 meses de faturas de exemplo
    for ($i = 0; $i < 12; $i++) {
        $date = now()->subMonths($i);
        
        // 2-3 faturas por mês
        for ($j = 0; $j < rand(2, 3); $j++) {
            App\Models\Invoice::create([
                'invoice_number' => "INV-{$date->format('Y-m')}-{$j}",
                'company_id' => $company->id,
                'client_id' => 1, // Ajuste conforme necessário
                'status' => 'paid',
                'total' => rand(1000, 5000),
                'payment_method' => 'pix',
                'issued_at' => $date,
                'due_at' => $date->addDays(30),
                'created_by' => $user->id,
            ]);
        }
    }
    
    // Criar 12 meses de despesas de exemplo
    for ($i = 0; $i < 12; $i++) {
        $date = now()->subMonths($i);
        
        // 1-2 despesas por mês
        for ($j = 0; $j < rand(1, 2); $j++) {
            App\Models\Expense::create([
                'company_id' => $company->id,
                'description' => "Despesa teste mês {$date->format('m/Y')} #{$j}",
                'value' => rand(100, 1000),
                'expense_category_id' => 1, // Ajuste conforme necessário
                'payment_method' => 'transfer',
                'created_at' => $date,
                'updated_at' => $date,
            ]);
        }
    }
    
    echo "✅ Dados de teste criados com sucesso!\n";
    echo "📊 Agora acesse /admin/reports para ver o gráfico\n";
} else {
    echo "\n✅ Dados suficientes encontrados!\n";
    echo "📊 Acesse /admin/reports para ver o gráfico\n";
}

exit(0);
?>
