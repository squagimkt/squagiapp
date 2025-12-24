<?php

echo "Testing event listeners from fresh bootstrap...\n";

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$provider = new \App\Providers\EventServiceProvider($app);

// Access the protected $listen property
$reflection = new ReflectionClass($provider);
$listenProperty = $reflection->getProperty('listen');
$listenProperty->setAccessible(true);
$listen = $listenProperty->getValue($provider);

echo "\n\$listen array from EventServiceProvider:\n";
foreach (array_keys($listen) as $key) {
    if (strpos($key, 'Webhook') !== false || strpos($key, 'Estimate') !== false || strpos($key, 'Invoice') !== false || strpos($key, 'Payment') !== false) {
        echo "  - $key\n";
    }
}
