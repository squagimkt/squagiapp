<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;

class CheckActivityLogs extends Command
{
    protected $signature = 'check:logs';
    protected $description = 'Check activity logs in database';

    public function handle()
    {
        $count = ActivityLog::count();
        $this->info("Total activity logs: {$count}");

        $latest = ActivityLog::latest('id')->limit(10)->get();
        
        $this->table(
            ['ID', 'Action', 'Model', 'User Type', 'Category', 'Created'],
            $latest->map(fn($log) => [
                $log->id,
                $log->action,
                "{$log->model_type}:{$log->model_id}",
                $log->user_type,
                $log->category,
                $log->created_at->format('Y-m-d H:i:s'),
            ])->toArray()
        );
    }
}
