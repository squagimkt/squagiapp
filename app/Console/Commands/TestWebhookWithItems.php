<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Estimate;
use App\Models\EstimateItem;
use App\Models\Company;
use App\Models\WebhookLog;

class TestWebhookWithItems extends Command
{
    protected $signature = 'webhook:test-items';
    protected $description = 'Test webhook with company, users and items';

    public function handle()
    {
        $this->line("═══════════════════════════════════════════════════════");
        $this->line("    Testing Webhook with Items and Values");
        $this->line("═══════════════════════════════════════════════════════\n");

        // Get first company
        $company = Company::first();
        if (!$company) {
            $this->error("❌ No company found!");
            return 1;
        }

        $this->line("Company: {$company->name}\n");

        // Create invoice with values
        $this->line("Creating invoice with items...");
        $webhookCountBefore = WebhookLog::count();

        $invoice = Invoice::create([
            'company_id' => $company->id,
            'user_company_id' => 1,
            'number' => 'INV-' . date('YmdHis'),
            'status' => 'pending',
            'hash' => bin2hex(random_bytes(12)),
            'subtotal' => 1000,
            'total_tax' => 100,
            'total' => 1100,
            'issued_at' => now(),
            'due_date' => now()->addDays(30),
        ]);

        $this->line("✅ Invoice created: ID {$invoice->id} | Total: R$ {$invoice->total}\n");

        // Create items
        $items = [
            [
                'name' => 'Consultoria de Negócios',
                'description' => 'Consultoria estratégica de negócios',
                'quantity' => 8,
                'value' => 100,
            ],
            [
                'name' => 'Desenvolvimento de Website',
                'description' => 'Desenvolvimento completo de website responsivo',
                'quantity' => 1,
                'value' => 200,
            ],
        ];

        foreach ($items as $itemData) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'name' => $itemData['name'],
                'description' => $itemData['description'],
                'value' => $itemData['value'],
            ]);
        }

        $this->line("📋 Items created:");
        foreach ($invoice->items as $item) {
            $this->line("   - {$item->name} (Value: R$ {$item->value})");
        }

        sleep(1);

        $webhookCountAfter = WebhookLog::count();
        $newLogs = $webhookCountAfter - $webhookCountBefore;

        if ($newLogs > 0) {
            $newLog = WebhookLog::orderByDesc('id')->first();
            
            $this->line("\n📨 Webhook Log Created:");
            $this->line("   Event: {$newLog->event}");
            $this->line("   Status: {$newLog->status}");
            
            // Get payload
            $payload = is_array($newLog->payload) ? $newLog->payload['data'] : json_decode($newLog->payload, true)['data'];
            
            $this->line("\n📦 Webhook Payload:");
            $this->line("   Invoice ID: {$payload['id']}");
            $this->line("   Number: {$payload['number']}");
            $this->line("   Total Amount: R$ {$payload['amount']}");
            $this->line("   Company: {$payload['company']['name']}");
            
            // Show items
            $this->line("\n📋 Items in Webhook:");
            foreach ($payload['items'] as $item) {
                $this->line("   - {$item['name']}");
                $this->line("     Descrição: {$item['description']}");
                $this->line("     Valor: R$ {$item['value']}");
            }

            // Show users
            $this->line("\n👥 Users in Webhook:");
            foreach ($payload['company']['users'] as $user) {
                $this->line("   - {$user['name']} ({$user['phone']}) - {$user['role']}");
            }

            $this->info("\n✅ SUCCESS! Webhook includes all data: amount, items, company and users!");
        } else {
            $this->error("\n❌ FAILED! Webhook not created!");
        }

        return 0;
    }
}
