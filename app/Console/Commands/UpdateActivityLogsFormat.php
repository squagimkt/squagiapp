<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class UpdateActivityLogsFormat extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'activity-logs:update-format';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Update activity logs format for invoices and estimates to new professional format';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Updating activity logs to new format...');

        // Atualizar ESTIMATES
        $estimateLogs = DB::table('activity_logs')
            ->where('category', 'estimate')
            ->get();

        $this->info("Processing " . count($estimateLogs) . " estimate logs");

        foreach ($estimateLogs as $log) {
            $estimate = DB::table('estimates')
                ->where('id', $log->model_id)
                ->select('id', 'status', 'duedate', 'total')
                ->first();

            if ($estimate) {
                $status = $this->translateStatus($estimate->status);
                $duedate = $estimate->duedate
                    ? \Carbon\Carbon::parse($estimate->duedate)->format('d/m/Y')
                    : '-';
                $value = $estimate->total
                    ? 'R$ ' . number_format($estimate->total, 2, ',', '.')
                    : '-';

                $newDescription = "ORC-{$estimate->id}\nStatus: {$status}\nVencimento: {$duedate}\nValor: {$value}";

                DB::table('activity_logs')
                    ->where('id', $log->id)
                    ->update(['description' => $newDescription]);

                $this->line("  ✓ ORC-{$estimate->id}");
            }
        }

        // Atualizar INVOICES
        $invoiceLogs = DB::table('activity_logs')
            ->where('category', 'invoice')
            ->get();

        $this->info("Processing " . count($invoiceLogs) . " invoice logs");

        foreach ($invoiceLogs as $log) {
            $invoice = DB::table('invoices')
                ->where('id', $log->model_id)
                ->select('id', 'status', 'duedate', 'value')
                ->first();

            if ($invoice) {
                $status = $this->translateStatus($invoice->status);
                $duedate = $invoice->duedate
                    ? \Carbon\Carbon::parse($invoice->duedate)->format('d/m/Y')
                    : '-';
                $value = $invoice->value
                    ? 'R$ ' . number_format($invoice->value, 2, ',', '.')
                    : '-';

                $newDescription = "#{$invoice->id}\nStatus: {$status}\nVencimento: {$duedate}\nValor: {$value}";

                DB::table('activity_logs')
                    ->where('id', $log->id)
                    ->update(['description' => $newDescription]);

                $this->line("  ✓ #{$invoice->id}");
            }
        }

        $this->info('Activity logs updated successfully!');
    }

    /**
     * Translate status to Portuguese
     */
    private function translateStatus(?string $status): string
    {
        $statuses = [
            'pending' => 'Pendente',
            'pendente' => 'Pendente',
            'sent' => 'Enviado',
            'enviado' => 'Enviado',
            'accepted' => 'Aceito',
            'aceito' => 'Aceito',
            'rejected' => 'Rejeitado',
            'rejeitado' => 'Rejeitado',
            'expired' => 'Expirado',
            'expirado' => 'Expirado',
            'invoiced' => 'Faturado',
            'faturado' => 'Faturado',
            'open' => 'Aberta',
            'aberta' => 'Aberta',
            'paid' => 'Paga',
            'paga' => 'Paga',
            'partial' => 'Parcial',
            'parcial' => 'Parcial',
            'overdue' => 'Vencida',
            'vencida' => 'Vencida',
            'cancelled' => 'Cancelada',
            'cancelada' => 'Cancelada',
        ];

        return $statuses[strtolower($status ?? 'pendente')] ?? ucfirst($status ?? 'Pendente');
    }
}
