<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Lead;
use App\Models\Note;
use App\Models\ActivityLog;

class TestAuditSystem extends Command
{
    protected $signature = 'audit:test';
    protected $description = 'Test if the audit system is working correctly';

    public function handle()
    {
        $this->info('=== Testing Audit System ===');
        $this->newLine();

        // Get the first user for authentication
        $user = \App\Models\User::first();
        if (!$user) {
            $this->error('No users found');
            return;
        }

        auth()->login($user);
        $this->info("Logged in as: {$user->first_name} {$user->last_name}");
        $this->newLine();

        // Test 1: Get a lead
        $this->info('Test 1: Fetching first lead...');
        $lead = Lead::first();
        if (!$lead) {
            $this->error('No leads found');
            return;
        }
        $this->info("Found lead: {$lead->first_name} {$lead->last_name} (ID: {$lead->id})");
        $this->newLine();

        // Test 2: Create a note (should trigger observer)
        $this->info('Test 2: Creating a note...');
        $note = $lead->notes()->create([
            'description' => 'Test note created at ' . now()->format('Y-m-d H:i:s'),
            'user_id' => $user->id,
        ]);
        $this->info("Note created with ID: {$note->id}");
        
        // Check if log was created
        $log = ActivityLog::where('model_id', $note->id)
            ->where('model_type', Note::class)
            ->first();
        
        if ($log) {
            $this->line("✓ Log created: {$log->description}");
        } else {
            $this->error('✗ No log found for note creation');
        }
        $this->newLine();

        // Test 3: Count all logs for this lead
        $this->info('Test 3: Checking all logs for this lead...');
        $logCount = ActivityLog::where('lead_id', $lead->id)->count();
        $this->line("Found {$logCount} logs for this lead");
        
        if ($logCount > 0) {
            $this->info('Recent logs:');
            ActivityLog::where('lead_id', $lead->id)
                ->latest('created_at')
                ->limit(5)
                ->get()
                ->each(function ($log) {
                    $this->line("  - [{$log->action}] {$log->category}: {$log->description}");
                });
        }
        $this->newLine();

        $this->info('=== Audit System Test Complete ===');
    }
}
