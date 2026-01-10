<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\DB;

class ClearInvoicesAndPayments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invoices:clear {--force : Skip the confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete all invoices and payments. Use --force to skip confirmation.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Show warning
        $this->warn('⚠️  AVISO: Esta ação vai apagar TODAS as faturas, pagamentos e itens de fatura!');
        $this->warn('Esta operação não pode ser desfeita.');
        $this->line('');

        // Ask for confirmation unless --force is used
        if (!$this->option('force')) {
            if (!$this->confirm('Tem certeza que deseja continuar?')) {
                $this->info('Operação cancelada.');
                return 0;
            }
        }

        try {
            // Get counts before deletion
            $invoiceCount = Invoice::count();
            $paymentCount = InvoicePayment::count();
            $itemCount = InvoiceItem::count();

            $this->info('Deletando...');

            // Disable foreign key constraints
            DB::statement('SET FOREIGN_KEY_CHECKS=0');

            try {
                // Delete in order of dependencies
                InvoicePayment::truncate();
                InvoiceItem::truncate();
                Invoice::truncate();

                // Reset auto-increment for MySQL
                DB::statement('ALTER TABLE invoice_payments AUTO_INCREMENT = 1');
                DB::statement('ALTER TABLE invoice_items AUTO_INCREMENT = 1');
                DB::statement('ALTER TABLE invoices AUTO_INCREMENT = 1');

                $this->info('✓ Deletadas ' . $invoiceCount . ' faturas');
                $this->info('✓ Deletados ' . $paymentCount . ' pagamentos');
                $this->info('✓ Deletados ' . $itemCount . ' itens de fatura');
                $this->info('✓ Auto-increment resetado');
            } finally {
                // Re-enable foreign key constraints
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }

            $this->info('✅ Operação concluída com sucesso!');
            return 0;
        } catch (\Throwable $e) {
            $this->error('❌ Erro ao deletar: ' . $e->getMessage());
            return 1;
        }
    }
}
