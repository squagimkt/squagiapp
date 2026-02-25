<?php

namespace App\Console\Commands;

use App\Models\Reminder;
use App\Models\Lead;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CreateTestReminders extends Command
{
    protected $signature = 'test:create-reminders';
    protected $description = 'Criar lembretes de teste';

    public function handle()
    {
        $this->info('=== CRIANDO LEMBRETES DE TESTE ===');
        $this->newLine();

        // Buscar um lead ou company para teste
        $lead = Lead::first();
        $company = \App\Models\Company::first();

        if (!$lead && !$company) {
            $this->error('Nenhum lead ou company encontrado!');
            return 1;
        }

        // Criar lembretes de teste com reminder_datetime no passado
        $times = [
            Carbon::now()->subMinutes(5),  // 5 minutos atrás
            Carbon::now()->subMinutes(2),  // 2 minutos atrás
            Carbon::now()->subSeconds(30), // 30 segundos atrás
            Carbon::now()->addMinutes(2),  // 2 minutos no futuro
        ];

        foreach ($times as $index => $dateTime) {
            $data = [
                'description' => "Teste de lembrete #{$index} - " . ($dateTime <= Carbon::now() ? 'VENCIDO' : 'PENDENTE'),
                'reminder_datetime' => $dateTime,
                'user_id' => 1,
                'sent' => false,
            ];

            if ($lead && $index % 2 == 0) {
                $data['lead_id'] = $lead->id;
                $entityType = 'Lead';
            } else {
                $data['company_id'] = $company->id;
                $entityType = 'Company';
            }

            $reminder = Reminder::create($data);

            $status = $dateTime <= Carbon::now() ? '🔴 VENCIDO' : '🟡 PENDENTE';
            $this->line("✅ Lembrete #{$reminder->id} criado: {$status} - {$dateTime} ({$entityType})");
        }

        $this->newLine();
        $this->info('Agora execute: php artisan debug:reminders');
        $this->info('E depois: php artisan reminders:send --verbose');
    }
}
