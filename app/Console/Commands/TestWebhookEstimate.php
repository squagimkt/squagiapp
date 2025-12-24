<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Estimate;
use App\Models\EstimateItem;
use App\Models\Company;
use App\Models\WebhookLog;

class TestWebhookEstimate extends Command
{
    protected $signature = 'webhook:test-estimate-items';
    protected $description = 'Test estimate webhook with items';

    public function handle()
    {
        $this->line("═══════════════════════════════════════════════════════");
        $this->line("    Testing Estimate Webhook with Items");
        $this->line("═══════════════════════════════════════════════════════\n");

        $company = Company::first();
        if (!$company) {
            $this->error("❌ No company found!");
            return 1;
        }

        $this->line("Company: {$company->name}\n");
        $this->line("Creating estimate with items...");

        $webhookCountBefore = WebhookLog::count();

        // Create estimate without triggering events
        $estimate = Estimate::withoutEvents(function () use ($company) {
            return Estimate::create([
                'company_id' => $company->id,
                'user_company_id' => 1,
                'status' => 'pending',
                'hash' => bin2hex(random_bytes(12)),
                'subtotal' => 800,
                'total_tax' => 80,
                'total' => 880,
            ]);
        });

        $this->line("✅ Estimate created: ID {$estimate->id}\n");

        // Create estimate items
        $items = [
            ['name' => 'Consultoria Estratégica', 'description' => 'Consultoria estratégica completa', 'value' => 500],
            ['name' => 'Análise de Mercado', 'description' => 'Análise detalhada de mercado', 'value' => 300],
        ];

        foreach ($items as $itemData) {
            EstimateItem::create([
                'estimate_id' => $estimate->id,
                'name' => $itemData['name'],
                'description' => $itemData['description'],
                'value' => $itemData['value'],
            ]);
        }

        $this->line("📋 Items created:");
        foreach ($estimate->estimateItems()->get() as $item) {
            $this->line("   - {$item->name}: R$ {$item->value}");
        }

        // Now dispatch the event with items loaded
        $estimate->load('estimateItems');
        event(new \App\Events\Webhooks\EstimateCreated($estimate));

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
            $this->line("   Estimate ID: {$payload['id']}");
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

            $this->info("\n✅ SUCCESS! Webhook includes amount, items, company, users and notification preferences!");
        } else {
            $this->error("\n❌ FAILED! Webhook not created!");
        }

        return 0;
    }
}
