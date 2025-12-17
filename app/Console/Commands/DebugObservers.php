<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Observers\ActivityObserver;
use Illuminate\Console\Command;

class DebugObservers extends Command
{
    protected $signature = 'debug:observers';
    protected $description = 'Debug model observers';

    public function handle()
    {
        $this->info('Debugging observers...');

        // Check if observer is registered
        $reflection = new \ReflectionClass(User::class);
        $this->info("User model file: " . $reflection->getFileName());

        // Try to manually trigger observer
        $this->info('1. Testing manual observer trigger...');
        $observer = new ActivityObserver();
        
        $user = User::make([
            'first_name' => 'Debug',
            'last_name' => 'User',
            'email' => 'debug-' . time() . '@test.com',
            'phone' => '11988776655',
            'password' => bcrypt('test'),
            'role' => 'user',
            'id' => 999,
        ]);

        $this->info("Calling observer->created() manually...");
        $observer->created($user);

        $logs = \App\Models\ActivityLog::where('model_type', 'User')->where('model_id', 999)->get();
        $this->info("Logs found: " . $logs->count());

        if ($logs->count() > 0) {
            $this->info("✓ Observer was called successfully!");
        } else {
            $this->error("✗ Observer didn't create log!");
        }

        // Check if User model has observers
        $this->info('2. Checking registered observers on User model...');
        
        // Try to create a user with observers
        User::observe(ActivityObserver::class);
        $this->info("✓ Manually registered observer");

        $user2 = User::create([
            'first_name' => 'Test2',
            'last_name' => 'User',
            'email' => 'test2-' . time() . '@test.com',
            'phone' => '11988776655',
            'password' => bcrypt('test'),
            'role' => 'user',
        ]);

        $this->info("✓ User created: ID {$user2->id}");

        sleep(1);
        $logs2 = \App\Models\ActivityLog::where('model_type', 'User')->where('model_id', $user2->id)->get();
        $this->info("Logs found: " . $logs2->count());

        if ($logs2->count() > 0) {
            $this->info("✓ Observer worked after manual registration!");
        } else {
            $this->error("✗ Observer still not working!");
        }
    }
}
