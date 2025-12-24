<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Company;
use App\Models\WebhookLog;
use Illuminate\Support\Facades\Http;

class TestEstimateApi extends Command
{
    protected $signature = 'webhook:test-estimate-api';
    protected $description = 'Test estimate creation via API (like the frontend does)';

    public function handle()
    {
        $this->line("═══════════════════════════════════════════════════════");
        $this->line("    Testing Estimate Creation via API");
        $this->line("═══════════════════════════════════════════════════════\n");

        $company = Company::first();
        if (!$company) {
            $this->error("❌ No company found!");
            return 1;
        }

        $this->line("Company: {$company->name}\n");
        $this->line("Creating estimate via API...");

        $webhookCountBefore = WebhookLog::count();

        // Prepare payload like the frontend does
        $payload = [
            'company_id' => $company->id,
            'type' => 'Avulso',
            'invoice_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDay()->format('Y-m-d'),
            'status' => 'pending',
            'subtotal' => 800,
            'total_tax' => 80,
            'total' => 880,
            'items' => [
                [
                    'name' => 'Consultoria Estratégica',
                    'description' => 'Consultoria estratégica completa',
                    'unit' => 1,
                    'value' => '500,00',
                    'tax_id' => [],
                ],
                [
                    'name' => 'Análise de Mercado',
                    'description' => 'Análise detalhada de mercado',
                    'unit' => 1,
                    'value' => '300,00',
                    'tax_id' => [],
                ],
            ],
        ];

        // Call the API
        $response = Http::post('http://localhost:8000/api/admin/estimates', $payload);

        $this->line("API Response Status: {$response->status()}");

        if ($response->successful()) {
            $data = $response->json();
            $estimateId = $data['id'] ?? null;
            $this->line("✅ Estimate created: ID {$estimateId}\n");

            sleep(1);

            $webhookCountAfter = WebhookLog::count();
            $newLogs = $webhookCountAfter - $webhookCountBefore;

            if ($newLogs > 0) {
                $newLog = WebhookLog::orderByDesc('id')->first();

                $this->line("📨 Webhook Log Created:");
                $this->line("   Event: {$newLog->event}");
                $this->line("   Status: {$newLog->status}");

                // Get payload
                $payload = is_array($newLog->payload) ? $newLog->payload['data'] : json_decode($newLog->payload, true)['data'];

                $this->line("\n📦 Webhook Payload:");
                $this->line("   Estimate ID: {$payload['id']}");
                $this->line("   Amount: R$ {$payload['amount']}");

                // Show items
                $this->line("\n📋 Items in Webhook (" . count($payload['items']) . "):");
                foreach ($payload['items'] as $item) {
                    $this->line("   - {$item['name']}: R$ {$item['value']}");
                    $this->line("     Descrição: {$item['description']}");
                }

                $this->info("\n✅ Items should appear if webhook was dispatched correctly!");
            } else {
                $this->error("\n❌ No webhook created!");
            }
        } else {
            $this->error("❌ API Error: " . $response->status());
            $this->error($response->body());
        }
    }
}
