<?php
/**
 * Script para limpar e recachear rotas em produção
 * Execute: php artisan_cache_refresh.php
 * Ou acesse via URL: https://crm.squagi.app.br/cache-refresh (se rota pública for adicionada)
 */

require __DIR__ . '/bootstrap/app.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);

// Executar comandos de cache
$status = 0;

// Route cache
$status |= $kernel->call('route:cache');
echo "✓ Route cache refreshed\n";

// View cache
$status |= $kernel->call('view:cache');
echo "✓ View cache refreshed\n";

// Config cache
$status |= $kernel->call('config:cache');
echo "✓ Config cache refreshed\n";

exit($status);
