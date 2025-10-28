<?php

namespace App\Console\Commands;

use App\Services\ExpenseRecurrenceService;
use Illuminate\Console\Command;

class GenerateRecurringExpenses extends Command
{
    protected $signature = 'expenses:generate-recurring';
    protected $description = 'Generate new expenses for recurring fixed expenses up to today';

    public function handle(ExpenseRecurrenceService $service): int
    {
        $count = $service->run();
        $this->info("Recurring expenses generated: {$count}");
        return self::SUCCESS;
    }
}
