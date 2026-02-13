<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TestInsertLog extends Command
{
    protected $signature = 'test:insert-log';
    protected $description = 'Test inserting activity log directly';

    public function handle()
    {
        $this->info("Testing direct insert to activity_logs table");

        // Insert a test log directly
        $inserted = DB::table('activity_logs')->insert([
            'user_id' => 1,
            'user_type' => 'user',
            'user_name' => 'Test User',
            'company_id' => NULL,
            'action' => 'test',
            'model_type' => 'App\\Models\\Note',
            'model_id' => 999,
            'category' => 'test',
            'description' => 'Test insert',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'CLI',
            'lead_id' => 1,
            'created_at' => now(),
        ]);

        $this->info("Inserted: " . ($inserted ? 'YES' : 'NO'));

        // Retrieve it
        $inserted = DB::table('activity_logs')
            ->whereModel_type('App\\Models\\Note')
            ->where('model_id', 999)
            ->first();

        if ($inserted) {
            $this->line("Found:");
            $this->line("  - ID: " . $inserted->id);
            $this->line("  - lead_id: " . ($inserted->lead_id ?? 'NULL'));
        } else {
            $this->error("Not found");
        }
    }
}
