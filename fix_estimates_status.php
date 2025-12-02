<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Estimate;

Estimate::whereIn('id', [19, 20, 21, 22])->update(['status' => 'pendente']);
echo 'Orçamentos 19, 20, 21, 22 atualizados para status pendente' . PHP_EOL;
