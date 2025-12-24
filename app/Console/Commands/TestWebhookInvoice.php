<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Company;
use App\Models\WebhookLog;

class TestWebhookInvoice extends Command
{
    protected $signature = 'webhook:test-invoice-items';
    protected $description = 'Test invoice webhook with items';

    public function handle()
    {
        $this->line("═══════════════════════════════════════════════════════");
        $this->line("    Testing Invoice Webhook with Items");
        $this->line("═══════════════════════════════════════════════════════\n");

        $company = Company::first();
        if (!$company) {
            $this->error("❌ No company found!");
            return 1;
        }

        $this->line("Company: {$company->name}\n");
        $this->line("Creating invoice with items...");

        $webhookCountBefore = WebhookLog::count();

        // Create invoice without triggering events
        $invoice = Invoice::withoutEvents(function () use ($company) {
            return Invoice::create([
                'company_id' => $company->id,
                'user_company_id' => 1,
                'type' => 'Avulso',
                'status' => 'pending',
                'hash' => bin2hex(random_bytes(16)),
                'subtotal' => 800,
                'total' => 880,
                'addedfrom' => 1,
            ]);
        });

        $this->line("✅ Invoice created: ID {$invoice->id}\n");

        // Create invoice items
        $items = [
            ['name' => 'Serviço de Desenvolvimento', 'description' => 'Serviço de desenvolvimento web', 'value' => 600],
            ['name' => 'Consultoria', 'description' => 'Consultoria técnica', 'value' => 200],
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
        foreach ($invoice->items()->get() as $item) {
            $this->line("   - {$item->name}: R$ {$item->value}");
        }

        // Now dispatch the event with items loaded
        $invoice->load('items');
        event(new \App\Events\Webhooks\InvoiceCreated($invoice));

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
            $this->line("   Amount: R$ {$payload['amount']}");
            $this->line("   Issued Date: {$payload['issued_date']}");
            $this->line("   Due Date: {$payload['due_date']}");
            $this->line("   Created At: {$payload['created_at']}");
            
            // Show items
            $this->line("\n📋 Items in Webhook (" . count($payload['items']) . "):");
            foreach ($payload['items'] as $item) {
                $this->line("   - {$item['name']}: R$ {$item['value']}");
                $this->line("     Descrição: {$item['description']}");
            }

            // Show users
            $this->line("\n👥 Users in Webhook:");
            foreach ($payload['company']['users'] as $user) {
                $this->line("   - {$user['name']} ({$user['phone']}) - {$user['role']}");
                if (isset($user['notification_preferences'])) {
                    $prefs = $user['notification_preferences'];
                    $enabled = [];
                    if ($prefs['push']) $enabled[] = 'Push';
                    if ($prefs['sms']) $enabled[] = 'SMS';
                    if ($prefs['whatsapp']) $enabled[] = 'WhatsApp';
                    if ($prefs['email']) $enabled[] = 'Email';
                    $this->line("     Notificações: " . implode(', ', $enabled));
                }
            }

            $this->info("\n✅ SUCCESS! Invoice webhook includes amount, items, company, users and notification preferences!");
        } else {
            $this->error("\n❌ FAILED! Webhook not created!");
        }

        return 0;
    }
}
