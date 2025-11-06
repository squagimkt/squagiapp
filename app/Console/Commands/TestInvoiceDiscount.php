<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Invoice;
use App\Models\Company;

class TestInvoiceDiscount extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:invoice-discount';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Testa o salvamento de desconto na fatura';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Busca uma empresa para teste
        $company = Company::first();
        if (!$company) {
            $this->error('Nenhuma empresa encontrada para teste');
            return 1;
        }

        $this->info('=== TESTANDO CONTROLLER DIRETAMENTE ===');
        
        // Simula request como o frontend enviaria
        $request = new \Illuminate\Http\Request();
        $request->merge([
            'company_id' => $company->id,
            'type' => 'Avulso',
            'invoice_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(30)->format('Y-m-d'),
            'discount_type' => 'percent',
            'discount_value' => 15, // 15%
            'items' => [
                [
                    'name' => 'Teste',
                    'description' => 'Item de teste',
                    'unit' => 1,
                    'value' => 100.00,
                    'tax_id' => []
                ]
            ]
        ]);

        $this->info('Dados enviados:');
        $this->info('discount_type: ' . $request->input('discount_type'));
        $this->info('discount_value: ' . $request->input('discount_value'));
        
        try {
            $controller = new \App\Http\Controllers\Admin\InvoiceController();
            $response = $controller->store($request);
            
            $this->info('Resposta recebida');
            
            // Busca a última fatura criada
            $lastInvoice = Invoice::latest()->first();
            $this->info("Última fatura ID: {$lastInvoice->id}");
            $this->info("Discount Type: {$lastInvoice->discount_type}");
            $this->info("Discount Value: {$lastInvoice->discount}");
            
        } catch (\Exception $e) {
            $this->error('Erro: ' . $e->getMessage());
        }

        return 0;
    }
}
