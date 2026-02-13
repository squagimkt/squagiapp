<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class InspectActivityLog extends Command
{
    protected $signature = 'audit:inspect';
    protected $description = 'Inspect activity logs';

    public function handle()
    {
        // Últimos 5 logs
        $logs = DB::table('activity_logs')
            ->latest('id')
            ->limit(5)
            ->get();

        $this->table(
            ['ID', 'User', 'Action', 'Category', 'Model', 'Lead ID', 'Description'],
            $logs->map(function ($log) {
                return [
                    $log->id,
                    $log->user_name,
                    $log->action,
                    $log->category,
                    $log->model_type . ' #' . $log->model_id,
                    $log->lead_id ?? 'NULL',
                    substr($log->description, 0, 50)
                ];
            })->toArray()
        );
    }
}
