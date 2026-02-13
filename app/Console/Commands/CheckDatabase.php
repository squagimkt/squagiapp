<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckDatabase extends Command
{
    protected $signature = 'db:check';
    protected $description = 'Check database directly';

    public function handle()
    {
        // Check the last note and its activity log
        $note = DB::table('notes')->latest('id')->first();
        $this->info("Last note in DB: ID " . $note->id . " | lead_id: " . $note->lead_id);

        // Check the activity log for that note
        $log = DB::table('activity_logs')
            ->where('model_id', $note->id)
            ->where('model_type', 'App\\Models\\Note')
            ->latest('id')
            ->first();

        if ($log) {
            $this->line("Activity log for that note:");
            $this->line("  - ID: " . $log->id);
            $this->line("  - lead_id in log: " . ($log->lead_id ?? 'NULL'));
            $this->line("  - Description: " . $log->description);
        } else {
            $this->error("No activity log found for that note!");
        }

        // Check all columns in activity_logs table
        $columns = DB::table('information_schema.COLUMNS')
            ->where('TABLE_SCHEMA', env('DB_DATABASE'))
            ->where('TABLE_NAME', 'activity_logs')
            ->pluck('COLUMN_NAME');

        $this->line("\nColumns in activity_logs table:");
        foreach ($columns as $col) {
            $this->line("  - " . $col);
        }
    }
}
