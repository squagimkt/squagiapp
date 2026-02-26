<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Verificar estrutura de service_logos
$logo = \App\Models\ServiceLogo::first();
if ($logo) {
    echo "📊 Colunas da tabela service_logos:\n";
    echo json_encode($logo->toArray(), JSON_PRETTY_PRINT) . "\n";
} else {
    echo "❌ Nenhum ServiceLogo encontrado\n";
}
?>
