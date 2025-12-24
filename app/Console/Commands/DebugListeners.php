<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Event;
use App\Events\Webhooks\EstimateCreated;
use App\Events\Webhooks\InvoiceCreated;

class DebugListeners extends Command
{
    protected $signature = 'debug:listeners';
    protected $description = 'Debug registered event listeners';

    public function handle()
    {
        $dispatcher = Event::getFacadeRoot();
        $listeners = $dispatcher->getRawListeners();

        $this->line('=== Total Events with Listeners ===');
        $this->line(count($listeners));
        
        $this->line("\n=== Specific Webhook Event Listeners ===");
        
        $check = [
            EstimateCreated::class,
            InvoiceCreated::class,
            'App\\Events\\Webhooks\\WebhookEvent',
        ];

        foreach ($check as $class) {
            $count = count($listeners[$class] ?? []);
            $this->line("$class: $count");
            if ($count > 0) {
                foreach ($listeners[$class] as $listener) {
                    $this->line("  - " . var_export($listener, true));
                }
            }
        }
        
        $this->line("\n=== All Event Classes ===");
        foreach (array_keys($listeners) as $eventClass) {
            if (strpos($eventClass, 'Webhook') !== false || strpos($eventClass, 'Estimate') !== false || strpos($eventClass, 'Invoice') !== false) {
                $this->line($eventClass);
            }
        }
    }
}
