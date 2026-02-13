<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Lead;
use App\Models\Note;
use Illuminate\Support\Facades\Schema;

class CheckNoteColumns extends Command
{
    protected $signature = 'note:check';
    protected $description = 'Check note table structure';

    public function handle()
    {
        $user = \App\Models\User::first();
        auth()->login($user);

        // Check columns
        $columns = Schema::getColumnListing('notes');
        $this->info('Columns in notes table:');
        foreach ($columns as $col) {
            $this->line('  - ' . $col);
        }

        $this->newLine();

        // Create a note
        $lead = Lead::first();
        $this->info("Creating note for lead #" . $lead->id);
        
        $note = $lead->notes()->create([
            'description' => 'Test at ' . now(),
            'user_id' => $user->id,
        ]);

        $this->info("Note created: #" . $note->id);
        $this->line("Note attributes:");
        foreach ($note->getAttributes() as $key => $value) {
            $this->line("  - $key: " . var_export($value, true));
        }

        $this->newLine();

        // Check ActivityLog
        $logs = \App\Models\ActivityLog::where('model_id', $note->id)
            ->where('model_type', Note::class)
            ->get();

        $this->info("ActivityLogs for this note: " . count($logs));
        foreach ($logs as $log) {
            $this->line("  - Log #" . $log->id . " | lead_id: " . ($log->lead_id ?? 'NULL'));
        }
    }
}
