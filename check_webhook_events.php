<?php

require 'bootstrap/app.php';

$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$total = \App\Models\WebhookEvent::count();
$active = \App\Models\WebhookEvent::where('is_active', true)->count();
$allEvents = \App\Models\WebhookEvent::all();

echo "Total WebhookEvents: $total\n";
echo "Active WebhookEvents: $active\n";
echo "\nEvents:\n";
foreach ($allEvents as $event) {
    echo " - {$event->name} (Key: {$event->key}, Active: {$event->is_active})\n";
}
