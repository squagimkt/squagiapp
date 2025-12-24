<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Invoice;
use App\Models\Estimate;
use App\Events\Webhooks\InvoiceExpiring;
use App\Events\Webhooks\EstimateExpiring;
use Carbon\Carbon;

class SendExpiringWebhooks extends Command
{
    protected $signature = 'webhook:send-expiring {--dry-run : Simula execução sem disparar webhooks}';
    protected $description = 'Envia webhooks para faturas e orçamentos vencidos/vencendo (até 7 dias)';

    public function handle()
    {
        // Usar timezone de São Paulo
        $now = Carbon::now('America/Sao_Paulo');
        $startDate = $now->copy()->subDays(999); // Já vencidas
        $endDate = $now->copy()->addDays(7); // Próximos 7 dias

        $this->line("═══════════════════════════════════════════════════════");
        $this->line("    Enviando Webhooks de Vencimento");
        $this->line("═══════════════════════════════════════════════════════\n");
        $this->line("Horário São Paulo: " . $now->format('Y-m-d H:i:s'));
        $this->line("Período: {$startDate->format('Y-m-d')} até {$endDate->format('Y-m-d')}\n");

        $invoiceCount = $this->processInvoices($now, $startDate, $endDate);
        $estimateCount = $this->processEstimates($now, $startDate, $endDate);

        $this->line("\n" . "═══════════════════════════════════════════════════════");
        $this->line("📊 Resumo:");
        $this->line("✅ Faturas: {$invoiceCount} webhook(s) enviado(s)");
        $this->line("✅ Orçamentos: {$estimateCount} webhook(s) enviado(s)");
        $this->line("═══════════════════════════════════════════════════════\n");

        if ($this->option('dry-run')) {
            $this->warn("⚠️  Modo simulação - nenhum webhook foi realmente enviado!");
        }
    }

    /**
     * Processar faturas vencidas/vencendo
     */
    private function processInvoices($now, $startDate, $endDate): int
    {
        $this->line("📧 Processando Faturas...");

        // Invoices que venceram ou vencerão até 7 dias
        $invoices = Invoice::whereBetween('duedate', [
            $startDate->format('Y-m-d'),
            $endDate->format('Y-m-d')
        ])
            ->where('status', '!=', 'paid') // Excluir pagas
            ->get();

        $count = 0;
        foreach ($invoices as $invoice) {
            $dueDate = Carbon::parse($invoice->duedate)->setTimezone('America/Sao_Paulo');
            $daysUntilExpiry = $now->diffInDays($dueDate, false); // Pode ser negativo

            // Apenas enviar se venceu ou vence dentro de 7 dias
            if ($daysUntilExpiry >= -999 && $daysUntilExpiry <= 7) {
                $statusLabel = $daysUntilExpiry === 0 ? '⏰' : ($daysUntilExpiry < 0 ? '❌' : '⏳');
                $this->line("   {$statusLabel} Invoice #{$invoice->id} - {$invoice->duedate} ({$daysUntilExpiry} dias)");

                if (!$this->option('dry-run')) {
                    event(new InvoiceExpiring($invoice, $daysUntilExpiry));
                }
                $count++;
            }
        }

        if ($count === 0) {
            $this->line("   ℹ️  Nenhuma fatura vencida/vencendo");
        }

        return $count;
    }

    /**
     * Processar orçamentos vencidos/vencendo
     */
    private function processEstimates($now, $startDate, $endDate): int
    {
        $this->line("\n📧 Processando Orçamentos...");

        // Estimates que vencerão até 7 dias
        $estimates = Estimate::whereBetween('duedate', [
            $startDate->format('Y-m-d'),
            $endDate->format('Y-m-d')
        ])
            ->where('status', '!=', 'accepted') // Excluir aceitos/convertidos
            ->where('status', '!=', 'rejected') // Excluir rejeitados
            ->get();

        $count = 0;
        foreach ($estimates as $estimate) {
            $dueDate = Carbon::parse($estimate->duedate)->setTimezone('America/Sao_Paulo');
            $daysUntilExpiry = $now->diffInDays($dueDate, false);

            // Apenas enviar se venceu ou vence dentro de 7 dias
            if ($daysUntilExpiry >= -999 && $daysUntilExpiry <= 7) {
                $statusLabel = $daysUntilExpiry === 0 ? '⏰' : ($daysUntilExpiry < 0 ? '❌' : '⏳');
                $this->line("   {$statusLabel} Estimate #{$estimate->id} - {$estimate->duedate} ({$daysUntilExpiry} dias)");

                if (!$this->option('dry-run')) {
                    event(new EstimateExpiring($estimate, $daysUntilExpiry));
                }
                $count++;
            }
        }

        if ($count === 0) {
            $this->line("   ℹ️  Nenhum orçamento vencido/vencendo");
        }

        return $count;
    }
}
