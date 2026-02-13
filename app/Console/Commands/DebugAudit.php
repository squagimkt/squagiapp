<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Lead;
use App\Models\ActivityLog;

class DebugAudit extends Command
{
    protected $signature = 'audit:debug';
    protected $description = 'Debug the audit system';

    public function handle()
    {
        $user = \App\Models\User::first();
        auth()->login($user);

        $lead = Lead::first();
        $this->info("Lead: {$lead->id} - {$lead->first_name}");

        $note = $lead->notes()->create([
            'description' => 'Debug test at ' . now(),
            'user_id' => $user->id,
        ]);

        $this->info("Note created: ID {$note->id}, Lead ID {$note->lead_id}");

        $logs = ActivityLog::where('lead_id', $lead->id)
            ->orWhere('model_id', $note->id)
            ->get();

        $this->info("Found " . count($logs) . " logs");
        
        foreach ($logs as $log) {
            $this->line("- [{$log->id}] {$log->created_at} | {$log->category} {$log->action} | {$log->description}");
            if ($log->lead_id) {
                $this->line("  └─ lead_id: {$log->lead_id}");
            } else {
                $this->error("  └─ lead_id is NULL!");
            }
        }
    }
}
