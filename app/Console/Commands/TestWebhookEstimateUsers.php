<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Estimate;
use App\Models\Company;
use App\Models\WebhookLog;

class TestWebhookEstimateUsers extends Command
{
    protected $signature = 'webhook:test-estimate-users';
    protected $description = 'Test estimate webhook with company users';

    public function handle()
    {
        $this->line("═══════════════════════════════════════════════════════");
        $this->line("    Testing Estimate Webhook with Company Users");
        $this->line("═══════════════════════════════════════════════════════\n");

        // Get company with users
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

        // Create estimate
        $this->line("\nCreating estimate...");
        $webhookCountBefore = WebhookLog::count();

        $estimate = Estimate::create([
            'company_id' => $company->id,
            'user_company_id' => 1,
            'status' => 'pending',
            'hash' => bin2hex(random_bytes(12)),
            'subtotal' => 300,
            'total_tax' => 30,
            'total' => 330,
            'date' => now(),
            'duedate' => now()->addDays(7),
        ]);

        $this->line("✅ Estimate created: ID {$estimate->id}");

        sleep(1);

        $webhookCountAfter = WebhookLog::count();
        $newLogs = $webhookCountAfter - $webhookCountBefore;

        if ($newLogs > 0) {
            $newLog = WebhookLog::orderByDesc('id')->first();
            
            $this->line("\n📨 Webhook Log Created:");
            $this->line("   Event: {$newLog->event}");
            $this->line("   Status: {$newLog->status}");
            
            // Get payload data
            $payload = is_array($newLog->payload) ? $newLog->payload['data'] : json_decode($newLog->payload, true)['data'];
            
            $this->line("\n📦 Webhook Payload:");
            $this->line("   Estimate ID: {$payload['id']}");
            $this->line("   Company: {$payload['company']['name']}");
            $this->line("   Company Users in payload: " . count($payload['company']['users']));
            
            if (count($payload['company']['users']) > 0) {
                $this->line("\n👥 Users in Webhook Payload:");
                foreach ($payload['company']['users'] as $user) {
                    $this->line("   - {$user['name']} ({$user['phone']}) - Role: {$user['role']}");
                }
                $this->info("\n✅ SUCCESS! Estimate webhook includes company users!");
            } else {
                $this->warn("\n⚠️ WARNING! No users in webhook payload!");
            }
        } else {
            $this->error("\n❌ FAILED! Webhook not created!");
        }

        return 0;
    }
}
