<?php
require __DIR__ . '/bootstrap/app.php';

$log = \App\Models\WebhookLog::latest()->first();
echo "Payload type: " . gettype($log->payload) . "\n";
echo "Payload structure:\n";
var_dump($log->payload);
