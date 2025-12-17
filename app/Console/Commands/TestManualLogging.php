<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\ActivityLog;
use Illuminate\Console\Command;

class TestManualLogging extends Command
{
    protected $signature = 'test:manual-logging';
    protected $description = 'Test manual activity logging';

    public function handle()
    {
        $this->info('Testing manual activity logging...');

        // Step 1: Insert log manually
        $this->info('1. Creating manual log entry...');
        $log = ActivityLog::create([
            'user_id' => null,
            'user_type' => 'system',
            'company_id' => null,
            'action' => 'test',
            'model_type' => 'User',
            'model_id' => 999,
            'category' => 'test',
            'description' => 'Manual test log',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'cli',
        ]);
        $this->info("✓ Manual log created: ID {$log->id}");

        // Step 2: Verify it exists
        $found = ActivityLog::find($log->id);
        if ($found) {
            $this->info("✓ Manual log found in database");
        } else {
            $this->error("✗ Manual log NOT found!");
            return;
        }

        // Step 3: Test user creation without observer
        $this->info('2. Testing user creation...');
        
        // Disable observers temporarily
        User::unsetEventDispatcher();
        
        $user = User::create([
            'first_name' => 'NoObs',
            'last_name' => 'User',
            'email' => 'noobs-' . time() . '@test.com',
            'phone' => '11988776655',
            'password' => bcrypt('test'),
            'role' => 'user',
        ]);
        $this->info("✓ User created without observers: ID {$user->id}");

        // Check if log was created
        $userLog = ActivityLog::where('model_type', 'User')
            ->where('model_id', $user->id)
            ->first();
        
        if ($userLog) {
            $this->error("✗ Log was created even though observers are disabled!");
        } else {
            $this->info("✓ No log created (as expected, observers disabled)");
        }

        // Step 4: Re-enable observers and test
        $this->info('3. Testing with observers enabled...');
        \Illuminate\Support\Facades\Event::listen('eloquent.*', function ($event) {
            $this->line("Event: $event");
        });

        // Re-initialize the event dispatcher
        User::setEventDispatcher(\Illuminate\Support\Facades\Event::getFacadeRoot());

        $user2 = User::create([
            'first_name' => 'WithObs',
            'last_name' => 'User',
            'email' => 'withobs-' . time() . '@test.com',
            'phone' => '11988776655',
            'password' => bcrypt('test'),
            'role' => 'user',
        ]);
        $this->info("✓ User created with observers: ID {$user2->id}");

        // Check if log was created
        sleep(1);
        $userLog2 = ActivityLog::where('model_type', 'User')
            ->where('model_id', $user2->id)
            ->first();
        
        if ($userLog2) {
            $this->info("✓ Log created with observer!");
        } else {
            $this->error("✗ Log NOT created even with observers!");
        }

        $this->newLine();
        $this->info('Test completed.');
    }
}
