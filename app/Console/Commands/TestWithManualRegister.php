<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\ActivityLog;
use App\Observers\ActivityObserver;
use Illuminate\Console\Command;

class TestWithManualRegister extends Command
{
    protected $signature = 'test:with-register';
    protected $description = 'Test logging with manual observer registration';

    public function handle()
    {
        $this->info('Testing with manual observer registration...');

        // Manually register the observer
        $this->info('1. Registering ActivityObserver on User model...');
        User::observe(ActivityObserver::class);
        $this->info('✓ Observer registered');

        // Clear previous test logs
        ActivityLog::where('description', 'like', '%Manual test%')->delete();

        // Create a user
        $this->info('2. Creating test user...');
        $user = User::create([
            'first_name' => 'Manual',
            'last_name' => 'Test',
            'email' => 'manual-' . time() . '@test.com',
            'phone' => '11988776655',
            'password' => bcrypt('test'),
            'role' => 'user',
        ]);
        $this->info("✓ User created: ID {$user->id}");

        // Wait a moment
        sleep(1);

        // Check logs
        $this->info('3. Checking activity logs...');
        $logs = ActivityLog::where('model_type', 'User')
            ->where('model_id', $user->id)
            ->get();

        $this->info("Logs found: {$logs->count()}");

        if ($logs->count() > 0) {
            $this->info("✓ SUCCESS! Observer is working!");
            foreach ($logs as $log) {
                $this->line("  - {$log->action}: {$log->description}");
            }
        } else {
            $this->error("✗ FAILED! No logs were created!");
        }
    }
}
