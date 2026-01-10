<?php

require 'vendor/autoload.php';
$app = require_once('bootstrap/app.php');

use App\Models\Estimate;

// Testa a lógica de verificação
$hash = '706c62a3327a971178532b79';
$estimate = Estimate::where('hash', $hash)->with(['company', 'lead'])->firstOrFail();

echo "\n=== TESTE DE LÓGICA ===\n";
echo "Orçamento ID: {$estimate->id}\n";
echo "company_id: " . ($estimate->company_id ? $estimate->company_id : 'NULL') . "\n";
echo "lead_id: " . ($estimate->lead_id ? $estimate->lead_id : 'NULL') . "\n";

// Verifica a condição
if ($estimate->company_id && !$estimate->lead_id) {
    echo "\n✅ RESULTADO: É EMPRESA - Deve gerar fatura automaticamente\n";
} elseif (!$estimate->company_id && $estimate->lead_id) {
    echo "\n✅ RESULTADO: É LEAD - Deve mostrar formulário\n";
} else {
    echo "\n❌ RESULTADO: INDEFINIDO\n";
}

?>
