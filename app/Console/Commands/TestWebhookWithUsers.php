<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Invoice;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\User;
use App\Models\WebhookLog;

class TestWebhookWithUsers extends Command
{
    protected $signature = 'webhook:test-users';
    protected $description = 'Test webhook with company users';

    public function handle()
    {
        $this->line("═══════════════════════════════════════════════════════");
        $this->line("    Testing Webhook with Company Users");
        $this->line("═══════════════════════════════════════════════════════\n");

        // Get or create company with users
        $company = Company::first();
        if (!$company) {
            $this->error("❌ No company found in database!");
            return 1;
        }

        $this->line("Company: {$company->name}");
        
        // Get users for this company
        $companyUsers = $company->users()->with('user')->get();
        $this->line("Users in company: {$companyUsers->count()}");
        
        foreach ($companyUsers as $cu) {
            $this->line("  - {$cu->user->name} ({$cu->user->phone}) - Role: {$cu->role}");
        }

        // Create invoice
        $this->line("\nCreating invoice...");
        $webhookCountBefore = WebhookLog::count();

        $invoice = Invoice::create([
            'company_id' => $company->id,
            'user_company_id' => 1,
            'number' => 'INV-' . time(),
            'status' => 'pending',
            'hash' => bin2hex(random_bytes(12)),
            'subtotal' => 500,
            'total_tax' => 50,
            'total' => 550,
            'issued_at' => now(),
            'due_date' => now()->addDays(30),
        ]);

        $this->line("✅ Invoice created: ID {$invoice->id}");

        sleep(1);

        $webhookCountAfter = WebhookLog::count();
        $newLogs = $webhookCountAfter - $webhookCountBefore;

        if ($newLogs > 0) {
            $newLog = WebhookLog::orderByDesc('id')->first();
            
            $this->line("\n📨 Webhook Log Created:");
            $this->line("   Event: {$newLog->event}");
            $this->line("   Status: {$newLog->status}");
            
            // Decode and show payload
            $payload = is_array($newLog->payload) ? $newLog->payload['data'] : json_decode($newLog->payload, true)['data'];
            
            $this->line("\n📦 Webhook Payload:");
            $this->line("   Invoice ID: {$payload['id']}");
            $this->line("   Company: {$payload['company']['name']}");
            $this->line("   Company Users in payload: " . count($payload['company']['users']));
            
            if (count($payload['company']['users']) > 0) {
                $this->line("\n👥 Users in Webhook Payload:");
                foreach ($payload['company']['users'] as $user) {
                    $this->line("   - {$user['name']} ({$user['phone']}) - Role: {$user['role']}");
                }
                $this->info("\n✅ SUCCESS! Webhook includes company users!");
            } else {
                $this->warn("\n⚠️ WARNING! No users in webhook payload!");
            }
        } else {
            $this->error("\n❌ FAILED! Webhook not created!");
        }

        return 0;
    }
}
