<?php

namespace App\Console\Commands;

use App\Models\Reminder;
use Carbon\Carbon;
use Illuminate\Console\Command;

class DebugReminders extends Command
{
    protected $signature = 'debug:reminders';
    protected $description = 'Debug de lembretes';

    public function handle()
    {
        $this->info('=== DEBUG DE LEMBRETES ===');
        $this->newLine();

        // Total
        $total = Reminder::count();
        $this->info("Total de lembretes: {$total}");

        // Não enviados
        $unsent = Reminder::where('sent', false)->count();
        $this->info("Não enviados: {$unsent}");

        // Vencidos
        $now = Carbon::now();
        $due = Reminder::where('sent', false)
            ->where('reminder_datetime', '<=', $now)
            ->count();
        $this->info("Vencidos (sent=false e reminder_datetime<={$now}): {$due}");

        $this->newLine();
        $this->info('Últimos 5 lembretes não enviados:');

        $reminders = Reminder::where('sent', false)
            ->with(['lead', 'company'])
            ->orderBy('reminder_datetime', 'desc')
            ->limit(5)
            ->get();

        if ($reminders->isEmpty()) {
            $this->warn('Nenhum lembrete não enviado!');
        } else {
            foreach ($reminders as $r) {
                $dueLabel = $r->reminder_datetime <= $now ? '🔴 VENCIDO' : '🟡 PENDENTE';
                $leadName = $r->lead?->name ?? 'N/A';
                $companyName = $r->company?->name ?? 'N/A';
                
                $this->line("ID: {$r->id} | {$dueLabel} | {$r->reminder_datetime}");
                $this->line("  Lead: {$leadName} | Company: {$companyName}");
                $this->line("  Descrição: {$r->description}");
                $this->newLine();
            }
        }

        $this->info("Data/hora atual: {$now}");
        $this->info("Timezone: " . config('app.timezone'));
    }
}
