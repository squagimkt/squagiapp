<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\InvoiceRecurrenceService;

class GenerateRecurringInvoices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invoices:generate-recurring';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate missing recurring invoices up to today';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Generating recurring invoices...');
        
        $service = new InvoiceRecurrenceService();
        $created = $service->run();
        
        if ($created > 0) {
            $this->info("Successfully created {$created} recurring invoices.");
        } else {
            $this->info('No recurring invoices needed to be created.');
        }
        
        return Command::SUCCESS;
    }
}
