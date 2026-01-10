<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Estimate;
use App\Models\Lead;
use App\Models\Company;

class CreateTestEstimateLead extends Command
{
    protected $signature = 'create:test-estimate-lead';
    protected $description = 'Create a test estimate for a lead';

    public function handle()
    {
        // Pega o primeiro lead
        $lead = Lead::first();
        if (!$lead) {
            $this->error("Nenhum lead encontrado!");
            return;
        }

        // Pega primeira empresa
        $company = Company::first();

        // Cria orçamento de teste para lead (sem company_id)
        $estimate = Estimate::create([
            'lead_id' => $lead->id,
            'company_id' => null,
            'user_company_id' => $company->id ?? 1,
            'type' => 'Avulso',
            'status' => 'pending',
            'date' => now()->toDateString(),
            'duedate' => now()->addDays(7)->toDateString(),
            'subtotal' => 1000,
            'total_tax' => 100,
            'discount' => 0,
            'discount_type' => 'value',
            'discount_value' => 0,
            'total' => 1100,
            'value' => 0,
            'client_note' => 'Orçamento de teste para LEAD',
            'admin_note' => 'Teste de fluxo lead'
        ]);

        // Cria uma fatura de teste para o lead
        $invoice = \App\Models\Invoice::create([
            'lead_id' => $lead->id,
            'user_company_id' => $company->id ?? 1,
            'type' => 'Avulso',
            'hash' => bin2hex(random_bytes(12)),
            'status' => 'pending',
            'date' => now()->toDateString(),
            'duedate' => now()->addDays(7)->toDateString(),
            'subtotal' => 1100,
            'total_tax' => 0,
            'discount' => 0,
            'discount_type' => 'value',
            'discount_value' => 0,
            'total' => 1100,
            'value' => 0,
            'coupon_discount' => 0,
            'clientnote' => 'Fatura de teste para LEAD',
            'adminnote' => 'Teste de fluxo lead'
        ]);

        // Cria um item de teste na tabela invoice_items
        \DB::table('invoice_items')->insert([
            'name' => 'Serviço Teste',
            'description' => 'Descrição do serviço',
            'value' => 1100,
            'proposal_id' => $estimate->id,
            'invoice_id' => $invoice->id,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // Vincula a fatura ao orçamento
        $estimate->invoice_id = $invoice->id;
        $estimate->save();

        $this->info("\n✅ ORÇAMENTO DE TESTE CRIADO!");
        $this->line("ID: {$estimate->id}");
        $this->line("Lead: {$lead->first_name} {$lead->last_name}");
        $this->line("Email: {$lead->email}");
        $this->line("Acesse: /admin/estimates/{$estimate->id}/view\n");
    }
}
