<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Invoice;
use App\Models\Asaas;
use Illuminate\Support\Facades\DB;

class MigrateAsaasToMercadopago extends Command
{
    protected $signature = 'migrate:asaas-to-mercadopago {--force : Execute without confirmation}';
    protected $description = 'Migrate all pending/unpaid invoices from Asaas to Mercado Pago by removing Asaas payment records';

    public function handle()
    {
        $this->info('=== Migrando Faturas do Asaas para Mercado Pago ===\n');

        // Get pending invoices with Asaas records
        $pendingInvoices = Invoice::whereIn('status', ['pending', 'overdue', 'partial'])
            ->whereHas('asaas')
            ->with(['payments', 'asaas'])
            ->get();

        $totalPending = $pendingInvoices->count();
        $this->info("Encontradas {$totalPending} faturas pendentes com registros Asaas\n");

        if ($totalPending === 0) {
            $this->info('Nenhuma fatura para migrar.');
            return 0;
        }

        // Show details
        $this->info('Faturas a serem processadas:');
        $this->table(
            ['ID', 'Hash', 'Status', 'Total', 'Pago', 'Pendente', 'Data'],
            $pendingInvoices->map(function ($invoice) {
                $paid = $invoice->payments ? $invoice->payments->sum('value') : 0;
                $pending = max(0, $invoice->total - $paid);
                return [
                    $invoice->id,
                    substr($invoice->hash, 0, 12) . '...',
                    $invoice->status,
                    'R$ ' . number_format($invoice->total, 2, ',', '.'),
                    'R$ ' . number_format($paid, 2, ',', '.'),
                    'R$ ' . number_format($pending, 2, ',', '.'),
                    $invoice->created_at->format('d/m/Y'),
                ];
            })->toArray()
        );

        $this->warn("\n⚠️  ATENÇÃO: Isto irá DELETAR todos os registros Asaas dessas faturas!");
        $this->warn("Novos links de pagamento serão gerados automaticamente com Mercado Pago.\n");

        if (!$this->option('force')) {
            if (!$this->confirm('Deseja continuar?')) {
                $this->line('Migração cancelada.');
                return 1;
            }
        }

        // Process deletion
        $deletedCount = 0;
        $errorCount = 0;

        foreach ($pendingInvoices as $invoice) {
            try {
                $asaasRecords = $invoice->asaas;

                if ($asaasRecords) {
                    // Delete all Asaas records for this invoice
                    $asaasRecords->each(function ($asaas) {
                        $asaas->delete();
                    });

                    $deletedCount += count($asaasRecords);
                    $this->line("✓ Fatura #{$invoice->id} ({$invoice->hash}): {$asaasRecords->count()} registro(s) Asaas deletado(s)");
                }
            } catch (\Exception $e) {
                $errorCount++;
                $this->error("✗ Fatura #{$invoice->id}: Erro ao deletar - {$e->getMessage()}");
            }
        }

        $this->info("\n=== Resumo da Migração ===");
        $this->line("Total de registros Asaas deletados: {$deletedCount}");

        if ($errorCount > 0) {
            $this->error("Erros encontrados: {$errorCount}");
            return 1;
        }

        $this->info("\n✓ Migração concluída com sucesso!");
        $this->line("As faturas pendentes agora usarão Mercado Pago como método de pagamento.");
        $this->line("Novos links serão gerados automaticamente quando os clientes acessarem as faturas.");

        return 0;
    }
}
