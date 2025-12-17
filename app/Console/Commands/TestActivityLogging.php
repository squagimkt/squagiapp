<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\ActivityLog;
use Illuminate\Console\Command;

class TestActivityLogging extends Command
{
    protected $signature = 'test:logging';
    protected $description = 'Test activity logging system';

    public function handle()
    {
        $this->info('Starting activity logging test...');

        // Clear previous test logs
        ActivityLog::where('category', 'test')->delete();
        $this->info('✓ Cleared previous test logs');

        // Create a test user
        $this->info('Creating test user...');
        $user = User::create([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test-' . time() . '@example.com',
            'phone' => '119' . random_int(10000000, 99999999),
            'password' => bcrypt('password'),
            'role' => 'user',
        ]);
        $this->info("✓ User created: {$user->id}");

        // Wait a moment for the event to be processed
        sleep(1);

        // Check if log was created
        $log = ActivityLog::where('model_type', 'User')
            ->where('model_id', $user->id)
            ->where('action', 'create')
            ->first();

        if ($log) {
            $this->info("✓ CREATE log recorded: ID {$log->id}");
            $this->table(
                ['Field', 'Value'],
                [
                    ['Action', $log->action],
                    ['Model', $log->model_type . ':' . $log->model_id],
                    ['User Type', $log->user_type],
                    ['Category', $log->category],
                    ['Description', $log->description],
                ]
            );
        } else {
            $this->error('✗ CREATE log NOT recorded!');
        }

        // Update the user
        $this->info('Updating test user...');
        $user->update([
            'first_name' => 'Updated',
            'phone' => '119' . random_int(10000000, 99999999),
        ]);
        $this->info("✓ User updated");

        // Check if update log was created
        sleep(1);
        $updateLog = ActivityLog::where('model_type', 'User')
            ->where('model_id', $user->id)
            ->where('action', 'update')
            ->latest()
            ->first();

        if ($updateLog) {
            $this->info("✓ UPDATE log recorded: ID {$updateLog->id}");
            $changes = $updateLog->changes;
            $this->table(
                ['Field', 'Old Value', 'New Value'],
                $changes->map(fn($c) => [$c->field_name, $c->old_value, $c->new_value])->toArray()
            );
        } else {
            $this->error('✗ UPDATE log NOT recorded!');
        }

        // Delete the user
        $this->info('Deleting test user...');
        $user->delete();
        $this->info("✓ User deleted");

        // Check if delete log was created
        sleep(1);
        $deleteLog = ActivityLog::where('model_type', 'User')
            ->where('model_id', $user->id)
            ->where('action', 'delete')
            ->first();

        if ($deleteLog) {
            $this->info("✓ DELETE log recorded: ID {$deleteLog->id}");
        } else {
            $this->error('✗ DELETE log NOT recorded!');
        }

        // Summary
        $this->newLine();
        $this->info('Test completed!');
        $totalLogs = ActivityLog::where('model_type', 'User')
            ->where('model_id', $user->id)
            ->count();
        
        $this->info("Total logs recorded: {$totalLogs}");
    }
}
