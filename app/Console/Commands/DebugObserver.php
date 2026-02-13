<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Lead;
use App\Models\Note;
use App\Models\ActivityLog;

class DebugObserver extends Command
{
    protected $signature = 'debug:observer';
    protected $description = 'Debug observer with logging';

    public function handle()
    {
        $user = \App\Models\User::first();
        auth()->login($user);

        $lead = Lead::first();
        $this->info("Lead: " . $lead->id);

        // Let's manually check what's in the database after creation
        $countBefore = Note::count();
        $this->info("Notes before: " . $countBefore);

        $note = $lead->notes()->create([
            'description' => 'Manual test',
            'user_id' => $user->id,
        ]);

        $countAfter = Note::count();
        $this->info("Notes after: " . $countAfter);
        $this->info("New note ID: " . $note->id);
        $this->info("New note lead_id: " . $note->lead_id);

        // Check database directly
        $noteFromDb = Note::find($note->id);
        $this->info("Note from DB lead_id: " . $noteFromDb->lead_id);

        // Check activity logs - get ONLY recent ones for the note
        $logs = ActivityLog::where('model_id', $note->id)
            ->where('model_type', 'App\\Models\\Note')
            ->latest('id')
            ->limit(1)
            ->get();
        $this->info("Activity logs: " . count($logs));
        foreach ($logs as $log) {
            $this->line("  ID: " . $log->id . " | lead_id in log: " . ($log->lead_id ?? 'NULL'));
            $this->line("  Description: " . $log->description);
        }
    }
}
