<?php

namespace App\Console\Commands;

use App\Models\Reminder;
use App\Services\Webhooks\WebhookDispatcher;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendRemindersCommand extends Command
{
    protected $signature = 'reminders:send';
    protected $description = 'Enviar lembretes via webhook (verifica a cada minuto)';

    protected WebhookDispatcher $dispatcher;

    public function __construct(WebhookDispatcher $dispatcher)
    {
        parent::__construct();
        $this->dispatcher = $dispatcher;
    }

    public function handle(): int
    {
        try {
            // Obter a data/hora atual
            $now = Carbon::now();
            
            $this->info("🔍 Verificando lembretes às {$now}");
            
            // Buscar lembretes não enviados que devem ser disparados
            // Cobrindo:
            // 1. Lembretes que já passou a hora (minutos anteriores/iguais de hoje)
            // 2. Lembretes exatamente na hora atual
            $reminders = Reminder::where('sent', false)
                ->where('reminder_datetime', '<=', $now)
                ->get();

            if ($reminders->isEmpty()) {
                $this->info('✅ Nenhum lembrete para enviar no momento');
                Log::debug('Nenhum lembrete para enviar no momento');
                return self::SUCCESS;
            }

            $this->info("📌 Encontrados {$reminders->count()} lembretes para enviar");

            $sentCount = 0;

            foreach ($reminders as $reminder) {
                try {
                    $this->info("  ► Processando reminder #{$reminder->id}...");
                    
                    // Preparar dados do lembrete
                    $payload = $this->buildReminderPayload($reminder);

                    if ($payload === null) {
                        $this->warn("    ⚠️ Não foi possível construir payload");
                        Log::warning('Não foi possível construir payload para reminder', [
                            'reminder_id' => $reminder->id,
                        ]);
                        continue;
                    }

                    $this->info("    🚀 Disparando webhook...");
                    
                    // Disparar webhook
                    $this->dispatcher->dispatch(
                        'reminder.sent',
                        'reminder',
                        $reminder->id,
                        $payload
                    );

                    // Marcar como enviado
                    $reminder->update(['sent' => true]);
                    $sentCount++;

                    $this->info("    ✅ Lembrete #{$reminder->id} enviado!");
                    Log::info('✅ Lembrete enviado com sucesso', [
                        'reminder_id' => $reminder->id,
                        'lead_id' => $reminder->lead_id,
                        'company_id' => $reminder->company_id,
                        'reminder_datetime' => $reminder->reminder_datetime,
                    ]);

                } catch (\Exception $e) {
                    $this->error("    ❌ Erro: {$e->getMessage()}");
                    Log::error('❌ Erro ao enviar lembrete', [
                        'reminder_id' => $reminder->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $this->info("📊 Resumo: {$sentCount}/{$reminders->count()} lembretes enviados com sucesso");
            Log::info("✅ Lembretes enviados: {$sentCount}/{$reminders->count()}");
            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("❌ Erro crítico: {$e->getMessage()}");
            Log::error('❌ Erro no comando de lembretes', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return self::FAILURE;
        }
    }

    /**
     * Construir payload do lembrete com dados do lead ou empresa
     */
    private function buildReminderPayload(Reminder $reminder): ?array
    {
        try {
            if ($reminder->lead_id && $reminder->lead) {
                // Lembrete vinculado a Lead
                $lead = $reminder->lead;
                return [
                    'type' => 'lead',
                    'reminder_id' => $reminder->id,
                    'text' => $reminder->description,
                    'name' => $lead->name,
                    'phone' => $lead->phone,
                    'email' => $lead->email,
                    'reminder_datetime' => $reminder->reminder_datetime->toIso8601String(),
                    'entity' => [
                        'id' => $lead->id,
                        'type' => 'lead',
                        'name' => $lead->name,
                    ],
                ];
            } elseif ($reminder->company_id && $reminder->company) {
                // Lembrete vinculado a Company
                $company = $reminder->company;
                return [
                    'type' => 'company',
                    'reminder_id' => $reminder->id,
                    'text' => $reminder->description,
                    'name' => $company->name,
                    'phone' => $company->phone,
                    'email' => $company->email ?? '',
                    'reminder_datetime' => $reminder->reminder_datetime->toIso8601String(),
                    'entity' => [
                        'id' => $company->id,
                        'type' => 'company',
                        'name' => $company->name,
                    ],
                ];
            }

            return null;

        } catch (\Exception $e) {
            Log::error('Erro ao construir payload do lembrete', [
                'reminder_id' => $reminder->id,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }
}
