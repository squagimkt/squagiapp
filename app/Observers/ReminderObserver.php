<?php

namespace App\Observers;

use App\Models\Reminder;
use Illuminate\Support\Facades\DB;

class ReminderObserver
{
    public function created(Reminder $reminder)
    {
        $reminderFromDb = Reminder::find($reminder->id);
        $leadId = $reminderFromDb ? $reminderFromDb->lead_id : $reminder->lead_id;
        $reminderDateTime = $reminder->reminder_datetime ? $reminder->reminder_datetime->format('d/m/Y H:i') : '';
        
        $description = 'Lembrete criado: ' . $reminder->description . ' | Para: ' . $reminderDateTime;
        
        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'created',
                Reminder::class,
                $reminder->id,
                'reminder',
                $description,
                request()->ip(),
                request()->userAgent(),
                $leadId,
                now(),
            ]
        );
    }

    public function updated(Reminder $reminder)
    {
        $reminderFromDb = Reminder::find($reminder->id);
        $leadId = $reminderFromDb ? $reminderFromDb->lead_id : $reminder->lead_id;
        $reminderDateTime = $reminder->reminder_datetime ? $reminder->reminder_datetime->format('d/m/Y H:i') : '';
        
        // Verificar se 'sent' foi marcado como true
        $dirty = $reminder->getDirty();
        
        if (isset($dirty['sent']) && $reminder->sent === true) {
            $description = '✓ Lembrete marcado como lembrado: ' . $reminder->description . ' | Para: ' . $reminderDateTime;
        } else {
            $description = 'Lembrete atualizado: ' . $reminder->description . ' | Para: ' . $reminderDateTime;
        }
        
        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'updated',
                Reminder::class,
                $reminder->id,
                'reminder',
                $description,
                request()->ip(),
                request()->userAgent(),
                $leadId,
                now(),
            ]
        );
    }

    public function deleted(Reminder $reminder)
    {
        $reminderDateTime = $reminder->reminder_datetime ? $reminder->reminder_datetime->format('d/m/Y H:i') : '';
        $description = 'Lembrete deletado: ' . $reminder->description . ' | Para: ' . $reminderDateTime;
        
        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'deleted',
                Reminder::class,
                $reminder->id,
                'reminder',
                $description,
                request()->ip(),
                request()->userAgent(),
                $reminder->lead_id,
                now(),
            ]
        );
    }
}

