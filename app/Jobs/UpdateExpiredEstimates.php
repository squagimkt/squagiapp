<?php

namespace App\Jobs;

use App\Models\Estimate;
use App\Enums\StatusEnum;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class UpdateExpiredEstimates implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $today = date('Y-m-d');
        
        // Find all pending estimates with duedate < today and update to expired
        Estimate::where('status', StatusEnum::ESTIMATE_PENDING)
            ->whereNotNull('duedate')
            ->whereRaw('DATE(duedate) < ?', [$today])
            ->update(['status' => StatusEnum::ESTIMATE_EXPIRED]);
    }
}
