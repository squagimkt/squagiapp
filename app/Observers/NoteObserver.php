<?php

namespace App\Observers;

use App\Models\Note;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\DB;

class NoteObserver
{
    public function created(Note $note)
    {
        // Get lead_id from the note's actual database attributes
        $noteFromDb = Note::find($note->id);
        $leadId = $noteFromDb ? $noteFromDb->lead_id : $note->lead_id;
        
        // Use DB::insert directly to ensure lead_id is saved
        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'created',
                Note::class,
                $note->id,
                'note',
                'Nota criada: ' . $note->description,
                request()->ip(),
                request()->userAgent(),
                $leadId,
                now(),
            ]
        );
    }

    public function updated(Note $note)
    {
        $changes = $note->getChanges();
        $noteFromDb = Note::find($note->id);
        $leadId = $noteFromDb ? $noteFromDb->lead_id : $note->lead_id;
        
        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'updated',
                Note::class,
                $note->id,
                'note',
                'Nota atualizada: ' . $note->description,
                request()->ip(),
                request()->userAgent(),
                $leadId,
                now(),
            ]
        );
    }

    public function deleted(Note $note)
    {
        DB::insert('INSERT INTO activity_logs (user_id, user_type, user_name, company_id, action, model_type, model_id, category, description, ip_address, user_agent, lead_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                auth()->id(),
                'user',
                auth()->user() ? auth()->user()->first_name . ' ' . auth()->user()->last_name : 'Sistema',
                auth()->user()?->company_id,
                'deleted',
                Note::class,
                $note->id,
                'note',
                'Nota deletada: ' . $note->description,
                request()->ip(),
                request()->userAgent(),
                $note->lead_id,
                now(),
            ]
        );
    }
}

