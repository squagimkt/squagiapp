<?php

namespace App\Console\Commands;

use App\Jobs\UpdateExpiredEstimates;
use Illuminate\Console\Command;

class UpdateExpiredEstimatesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'update-expired-estimates';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Updates expired estimates status from pending to expired';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {
            (new UpdateExpiredEstimates())->handle();
            $this->info('✅ Expired estimates updated successfully');
            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error('❌ Error updating expired estimates: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
