<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Seeder;

class InvoicePaymentWebhookTestSeeder extends Seeder
{
    /**
     * Seeder para testar o webhook de pagamento
     * Cria uma fatura, itens e um pagamento para dispara o webhook
     */
    public function run(): void
    {
        // Buscar ou criar empresa
        $company = Company::first() ?? Company::create([
            'name' => 'Test Company',
            'email' => 'test@company.com',
            'phone' => '(11) 99999-9999',
            'document' => '12345678000190',
            'website' => 'https://company.com',
        ]);

        // Buscar ou criar usuário
        $user = User::first() ?? User::create([
            'name' => 'Test User',
            'email' => 'test@user.com',
            'phone' => '(11) 98888-8888',
            'password' => bcrypt('password'),
        ]);

        // Criar fatura
        $invoice = Invoice::create([
            'company_id' => $company->id,
            'reference' => 'INV-TEST-001',
            'date' => now(),
            'duedate' => now()->addDays(30),
            'total' => 1000.00,
            'status' => 'Aberta',
            'description' => 'Test Invoice for Payment Webhook',
        ]);

        // Criar itens
        Item::create([
            'invoice_id' => $invoice->id,
            'name' => 'Test Service',
            'description' => 'Test service description',
            'value' => 1000.00,
        ]);

        // Criar pagamento (dispara o webhook automaticamente)
        $payment = InvoicePayment::create([
            'invoice_id' => $invoice->id,
            'payer_company_id' => $company->id,
            'payer_user_id' => $user->id,
            'value' => 1000.00,
            'paymentmode' => 'pix',
            'paymentmethod' => 'manual',
            'date' => now(),
            'daterecorded' => now(),
            'transactionid' => 'TEST-TXN-' . uniqid(),
            'note' => 'Test payment for webhook',
        ]);

        echo "✅ Invoice Payment created: ID {$payment->id}\n";
        echo "✅ Webhook should have been dispatched automatically\n";
        echo "📊 Check webhook_logs table for the sent webhook\n";
    }
}
