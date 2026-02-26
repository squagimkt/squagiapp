<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Verificar o Model Service
$service = \App\Models\Service::first();
echo "📊 Colunas da tabela services:\n";
echo json_encode($service->toArray(), JSON_PRETTY_PRINT) . "\n";

// Verificar fillable
$model = new \App\Models\Service();
echo "\n📝 Fillable:\n";
echo json_encode($model->getFillable(), JSON_PRETTY_PRINT) . "\n";
?>
