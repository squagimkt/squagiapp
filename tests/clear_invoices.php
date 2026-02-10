<?php
/**
 * Script para apagar todas as faturas e pagamentos
 * Usar: php clear_invoices.php [--force]
 */

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);

// Build command with arguments
$status = $kernel->call('invoices:clear', [
    '--force' => in_array('--force', $_SERVER['argv'] ?? [])
]);

exit($status);
