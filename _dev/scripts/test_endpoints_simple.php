#!/usr/bin/env php
<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);

// Run the test
$status = $kernel->handle(
    $input = new \Symfony\Component\Console\Input\ArrayInput([
        'command' => 'tinker',
    ]),
    new \Symfony\Component\Console\Output\ConsoleOutput
);

echo "To test the endpoints manually:\n";
echo "1. Open your browser and visit: http://localhost/admin/services/1\n";
echo "2. You should see JSON with service details\n";
echo "3. Also test: http://localhost/admin/invoices/1\n";
echo "4. You should see JSON with invoice details\n\n";

$kernel->terminate($input, $status);

exit($status);
