<?php
// Script to create 100 test invoices via Laravel Eloquent
// Usage: php scripts/create_100_invoices.php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Company;

echo "Iniciando criação de 100 faturas de teste...\n";

// Ensure we have a company to attach invoices to
$company = Company::first();
if (!$company) {
    echo "Nenhuma company encontrada — criando uma company de teste.\n";
    $companyId = DB::table('companies')->insertGetId([
        'name' => 'Empresa Teste Automática - Invoices',
        'document' => preg_replace('/[^0-9]/', '', '123.456.789-09'),
        'email' => 'test-invoices@example.com',
        'phone' => preg_replace('/[^0-9]/', '', '11999999999'),
        'country' => 'Brazil',
        'state' => 'SP',
        'city' => 'São Paulo',
        'niche' => 'Teste',
        'status' => 1,
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s'),
    ]);
    $company = Company::find($companyId);
    echo "Company criada: id={$company->id}, name={$company->name}\n";
} else {
    echo "Usando company existente: id={$company->id}, name={$company->name}\n";
}

$created = 0;
$errors = 0;

DB::beginTransaction();
try {
    for ($i = 1; $i <= 100; $i++) {
        $subtotal = rand(10000, 100000) / 100; // random between 100.00 and 1000.00
        $hash = bin2hex(random_bytes(8));

        $date = (new DateTime())->modify('-' . rand(0, 60) . ' days')->format('Y-m-d');
        $duedate = (new DateTime($date))->modify('+10 days')->format('Y-m-d');

        $invoice = Invoice::create([
            'type' => 'Avulso',
            'company_id' => $company->id,
            'user_company_id' => null,
            'hash' => $hash,
            'date' => $date,
            'duedate' => $duedate,
            'coupon_id' => null,
            'subtotal' => $subtotal,
            'total_tax' => 0,
            'coupon_discount' => 0,
            'total' => $subtotal,
            'status' => 'pending',
            'addedfrom' => null,
            'allowed_payment_modes' => null,
            'clientnote' => 'Fatura de teste gerada automaticamente',
            'adminnote' => null,
            'collaborator_id' => null,
            'discount' => 0,
            'discount_type' => 'none',
            'infinite_recurrence' => false,
            'recurrence_period' => null,
            'total_cycles' => null,
            'parent_invoice_id' => null,
            'is_recurring' => false,
            'cycle_number' => null,
        ]);

        // Create one item for the invoice
        $item = InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'name' => "Serviço de teste #{$i}",
            'description' => 'Item gerado por script de testes',
            'unit' => 1,
            'value' => $subtotal,
            'tax_id' => null,
            'item_order' => 1,
        ]);

        // Recalculate totals (simple: subtotal already set, total equals subtotal)
        $invoice->subtotal = $subtotal;
        $invoice->total = $subtotal;
        $invoice->save();

        $created++;
        if ($created % 10 === 0) echo "Criadas: {$created}\n";
    }

    DB::commit();
    echo "Concluído: {$created} faturas criadas com sucesso.\n";
} catch (Exception $e) {
    DB::rollBack();
    echo "Erro ao criar faturas: " . $e->getMessage() . "\n";
}

echo "Fim do script.\n";
